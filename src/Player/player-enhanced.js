/**
 * Pvidheop Enhanced Player
 * 
 * Advanced HTML5 player with:
 * - Playback persistence (localStorage)
 * - Smooth animations
 * - Analytics tracking
 * - Font Awesome icons
 */

class PvidheopEnhancedPlayer {
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        if (!this.container) {
            throw new Error(`Container with ID "${containerId}" not found`);
        }

        this.options = this.mergeOptions(this.getDefaultOptions(), options);
        this.playerId = containerId;
        this.storageKey = `pvidheop_player_${this.options.mediaId || containerId}`;

        this.state = {
            playing: false,
            currentTime: 0,
            duration: 0,
            volume: this.options.volume,
            muted: this.options.muted,
            fullscreen: false,
            pip: false,
            playbackRate: this.options.playbackRate,
            quality: this.options.quality,
        };

        this.init();
    }

    /**
     * Initialize player
     */
    init() {
        this.setupHTML();
        this.setupEventListeners();
        this.loadFontAwesome();
        this.restorePlaybackState();
        this.setupAnimations();
    }

    /**
     * Load Font Awesome
     */
    loadFontAwesome() {
        if (!document.querySelector('link[href*="fontawesome"]')) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
            document.head.appendChild(link);
        }
    }

    /**
     * Setup player HTML with animations
     */
    setupHTML() {
        const video = this.container.querySelector('video, audio');
        if (!video) {
            throw new Error('No video or audio element found in container');
        }

        this.video = video;
        this.isAudio = video.tagName === 'AUDIO';

        // Create player wrapper
        const wrapper = document.createElement('div');
        wrapper.className = 'pvidheop-wrapper-enhanced';
        wrapper.style.cssText = `
            position: relative;
            width: 100%;
            height: 100%;
            background: #000;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow: hidden;
        `;

        // Add CSS animations
        this.addAnimationStyles();

        // Move video/audio into wrapper
        this.container.appendChild(wrapper);
        wrapper.appendChild(video);

        // Create controls
        this.createControls(wrapper);

        this.wrapper = wrapper;
    }

    /**
     * Add animation styles
     */
    addAnimationStyles() {
        if (document.getElementById('pvidheop-animations')) {
            return;
        }

        const style = document.createElement('style');
        style.id = 'pvidheop-animations';
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes slideUp {
                from { transform: translateY(20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }

            @keyframes slideDown {
                from { transform: translateY(-20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }

            @keyframes scaleIn {
                from { transform: scale(0.95); opacity: 0; }
                to { transform: scale(1); opacity: 1; }
            }

            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.7; }
            }

            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }

            .pvidheop-controls-enhanced {
                animation: slideUp 0.4s ease-out;
            }

            .pvidheop-button-enhanced {
                transition: all 0.2s ease;
            }

            .pvidheop-button-enhanced:hover {
                animation: scaleIn 0.2s ease-out;
            }

            .pvidheop-stat-badge {
                animation: fadeIn 0.3s ease-out;
            }

            .pvidheop-loading {
                animation: spin 1s linear infinite;
            }

            .pvidheop-progress-fill-enhanced {
                transition: width 0.1s linear;
            }

            .pvidheop-menu-enhanced {
                animation: slideDown 0.3s ease-out;
            }
        `;
        document.head.appendChild(style);
    }

    /**
     * Setup animations
     */
    setupAnimations() {
        // Fade in controls on hover
        this.wrapper.addEventListener('mousemove', () => {
            if (this.controls) {
                this.controls.style.animation = 'slideUp 0.3s ease-out';
                this.controls.style.opacity = '1';
            }
        });

        // Smooth progress bar animation
        this.video.addEventListener('timeupdate', () => {
            if (this.progress) {
                const percent = (this.video.currentTime / this.video.duration) * 100;
                this.progress.style.width = percent + '%';
            }
        });
    }

    /**
     * Create player controls with animations
     */
    createControls(wrapper) {
        const controls = document.createElement('div');
        controls.className = 'pvidheop-controls-enhanced';
        controls.style.cssText = `
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            padding: 20px 15px 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 100;
        `;

        // Progress bar
        const progressContainer = document.createElement('div');
        progressContainer.style.cssText = `
            width: 100%;
            height: 5px;
            background: rgba(255,255,255,0.2);
            border-radius: 2.5px;
            cursor: pointer;
            position: relative;
            transition: height 0.2s ease;
        `;

        const progress = document.createElement('div');
        progress.className = 'pvidheop-progress-fill-enhanced';
        progress.style.cssText = `
            height: 100%;
            background: linear-gradient(90deg, #e74c3c, #c0392b);
            border-radius: 2.5px;
            width: 0%;
        `;
        progressContainer.appendChild(progress);

        // Control buttons
        const buttonContainer = document.createElement('div');
        buttonContainer.style.cssText = `
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #fff;
            font-size: 14px;
        `;

        // Left controls
        const leftControls = document.createElement('div');
        leftControls.style.cssText = `
            display: flex;
            align-items: center;
            gap: 10px;
        `;

        // Play/Pause button
        const playBtn = this.createButton(
            '<i class="fas fa-play"></i>',
            'Play',
            () => this.togglePlay()
        );
        leftControls.appendChild(playBtn);

        // Volume control
        const volumeContainer = document.createElement('div');
        volumeContainer.style.cssText = `
            display: flex;
            align-items: center;
            gap: 8px;
        `;

        const volumeBtn = this.createButton(
            '<i class="fas fa-volume-high"></i>',
            'Mute',
            () => this.toggleMute()
        );
        volumeContainer.appendChild(volumeBtn);

        const volumeSlider = document.createElement('input');
        volumeSlider.type = 'range';
        volumeSlider.min = '0';
        volumeSlider.max = '100';
        volumeSlider.value = this.state.volume * 100;
        volumeSlider.style.cssText = `
            width: 80px;
            cursor: pointer;
            transition: all 0.2s ease;
        `;
        volumeSlider.addEventListener('input', (e) => {
            this.setVolume(e.target.value / 100);
        });
        volumeContainer.appendChild(volumeSlider);

        leftControls.appendChild(volumeContainer);

        // Time display
        const timeDisplay = document.createElement('div');
        timeDisplay.className = 'pvidheop-time-enhanced';
        timeDisplay.style.cssText = `
            font-size: 12px;
            font-variant-numeric: tabular-nums;
            animation: fadeIn 0.3s ease-out;
        `;
        timeDisplay.textContent = '00:00 / 00:00';
        leftControls.appendChild(timeDisplay);

        // Right controls
        const rightControls = document.createElement('div');
        rightControls.style.cssText = `
            display: flex;
            align-items: center;
            gap: 10px;
        `;

        // Playback speed
        const speedBtn = this.createButton(
            '<i class="fas fa-gauge"></i>',
            'Speed',
            () => this.showSpeedMenu()
        );
        rightControls.appendChild(speedBtn);

        // Speed menu
        const speedMenu = document.createElement('div');
        speedMenu.className = 'pvidheop-menu-enhanced';
        speedMenu.style.cssText = `
            position: absolute;
            bottom: 50px;
            right: 60px;
            background: rgba(0,0,0,0.95);
            border-radius: 5px;
            min-width: 100px;
            display: none;
            z-index: 102;
        `;

        const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
        speeds.forEach(speed => {
            const option = document.createElement('div');
            option.style.cssText = `
                padding: 8px 15px;
                cursor: pointer;
                transition: all 0.2s ease;
            `;
            option.textContent = speed === 1 ? 'Normal' : speed + 'x';
            option.addEventListener('click', () => this.setPlaybackRate(speed));
            option.addEventListener('mouseover', () => {
                option.style.background = 'rgba(255,255,255,0.2)';
                option.style.transform = 'translateX(5px)';
            });
            option.addEventListener('mouseout', () => {
                option.style.background = 'transparent';
                option.style.transform = 'translateX(0)';
            });
            speedMenu.appendChild(option);
        });

        rightControls.appendChild(speedMenu);

        // Picture in Picture (video only)
        if (!this.isAudio) {
            const pipBtn = this.createButton(
                '<i class="fas fa-window-restore"></i>',
                'PiP',
                () => this.togglePiP()
            );
            rightControls.appendChild(pipBtn);
        }

        // Fullscreen button (video only)
        if (!this.isAudio) {
            const fullscreenBtn = this.createButton(
                '<i class="fas fa-expand"></i>',
                'Fullscreen',
                () => this.toggleFullscreen()
            );
            rightControls.appendChild(fullscreenBtn);
        }

        buttonContainer.appendChild(leftControls);
        buttonContainer.appendChild(rightControls);

        controls.appendChild(progressContainer);
        controls.appendChild(buttonContainer);
        wrapper.appendChild(controls);

        // Store references
        this.controls = controls;
        this.progress = progress;
        this.progressContainer = progressContainer;
        this.timeDisplay = timeDisplay;
        this.playBtn = playBtn;
        this.volumeBtn = volumeBtn;
        this.volumeSlider = volumeSlider;
        this.speedMenu = speedMenu;

        // Show controls on hover with animation
        wrapper.addEventListener('mousemove', () => {
            controls.style.opacity = '1';
            this.hideControlsTimeout && clearTimeout(this.hideControlsTimeout);
            this.hideControlsTimeout = setTimeout(() => {
                if (!this.state.playing) return;
                controls.style.opacity = '0';
            }, 3000);
        });

        wrapper.addEventListener('mouseleave', () => {
            if (this.state.playing) {
                controls.style.opacity = '0';
            }
        });
    }

    /**
     * Create control button with animations
     */
    createButton(icon, title, onClick) {
        const btn = document.createElement('button');
        btn.className = 'pvidheop-button-enhanced';
        btn.innerHTML = icon;
        btn.title = title;
        btn.style.cssText = `
            background: none;
            border: none;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        `;
        btn.addEventListener('click', onClick);
        btn.addEventListener('mouseover', () => {
            btn.style.background = 'rgba(255,255,255,0.2)';
            btn.style.transform = 'scale(1.15)';
        });
        btn.addEventListener('mouseout', () => {
            btn.style.background = 'none';
            btn.style.transform = 'scale(1)';
        });
        return btn;
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        this.video.addEventListener('play', () => this.onPlay());
        this.video.addEventListener('pause', () => this.onPause());
        this.video.addEventListener('timeupdate', () => this.onTimeUpdate());
        this.video.addEventListener('durationchange', () => this.onDurationChange());
        this.video.addEventListener('ended', () => this.onEnded());

        this.progressContainer.addEventListener('click', (e) => this.seek(e));

        document.addEventListener('keydown', (e) => this.handleKeyboard(e));

        // Save playback state periodically
        setInterval(() => this.savePlaybackState(), 5000);

        // Save on page unload
        window.addEventListener('beforeunload', () => this.savePlaybackState());
    }

    /**
     * Handle keyboard shortcuts
     */
    handleKeyboard(e) {
        if (!this.options.keyboard) return;

        const target = e.target;
        if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') return;

        switch (e.key) {
            case ' ':
                e.preventDefault();
                this.togglePlay();
                break;
            case 'f':
                if (!this.isAudio) this.toggleFullscreen();
                break;
            case 'm':
                this.toggleMute();
                break;
            case 'ArrowLeft':
                this.video.currentTime = Math.max(0, this.video.currentTime - 5);
                break;
            case 'ArrowRight':
                this.video.currentTime = Math.min(this.video.duration, this.video.currentTime + 5);
                break;
        }
    }

    /**
     * Toggle play/pause
     */
    togglePlay() {
        if (this.state.playing) {
            this.video.pause();
        } else {
            this.video.play();
        }
    }

    /**
     * On play event
     */
    onPlay() {
        this.state.playing = true;
        this.playBtn.innerHTML = '<i class="fas fa-pause"></i>';
        this.playBtn.title = 'Pause';
        this.savePlaybackState();
    }

    /**
     * On pause event
     */
    onPause() {
        this.state.playing = false;
        this.playBtn.innerHTML = '<i class="fas fa-play"></i>';
        this.playBtn.title = 'Play';
        this.savePlaybackState();
    }

    /**
     * On time update
     */
    onTimeUpdate() {
        this.state.currentTime = this.video.currentTime;
        this.updateTimeDisplay();
    }

    /**
     * On duration change
     */
    onDurationChange() {
        this.state.duration = this.video.duration;
        this.updateTimeDisplay();
    }

    /**
     * On ended
     */
    onEnded() {
        if (this.options.loop) {
            this.video.currentTime = 0;
            this.video.play();
        }
        this.savePlaybackState();
    }

    /**
     * Update time display
     */
    updateTimeDisplay() {
        const current = this.formatTime(this.video.currentTime);
        const duration = this.formatTime(this.video.duration);
        this.timeDisplay.textContent = `${current} / ${duration}`;
    }

    /**
     * Toggle mute
     */
    toggleMute() {
        this.state.muted = !this.state.muted;
        this.video.muted = this.state.muted;
        this.updateVolumeIcon();
    }

    /**
     * Update volume icon
     */
    updateVolumeIcon() {
        if (this.state.muted || this.video.volume === 0) {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-xmark"></i>';
        } else if (this.video.volume < 0.5) {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-low"></i>';
        } else {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-high"></i>';
        }
    }

    /**
     * Set volume
     */
    setVolume(volume) {
        volume = Math.max(0, Math.min(1, volume));
        this.video.volume = volume;
        this.state.volume = volume;
        this.volumeSlider.value = volume * 100;
        this.state.muted = false;
        this.video.muted = false;
        this.updateVolumeIcon();
    }

    /**
     * Seek to time
     */
    seek(e) {
        const rect = this.progressContainer.getBoundingClientRect();
        const percent = (e.clientX - rect.left) / rect.width;
        this.video.currentTime = percent * this.video.duration;
    }

    /**
     * Set playback rate
     */
    setPlaybackRate(rate) {
        this.video.playbackRate = rate;
        this.state.playbackRate = rate;
        this.savePlaybackState();
    }

    /**
     * Show speed menu
     */
    showSpeedMenu() {
        this.speedMenu.style.display = this.speedMenu.style.display === 'none' ? 'block' : 'none';
    }

    /**
     * Toggle Picture in Picture
     */
    togglePiP() {
        if (document.pictureInPictureElement) {
            document.exitPictureInPicture();
        } else {
            this.video.requestPictureInPicture();
        }
    }

    /**
     * Toggle fullscreen
     */
    toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            this.wrapper.requestFullscreen();
        }
    }

    /**
     * Format time
     */
    formatTime(seconds) {
        if (isNaN(seconds)) return '00:00';
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = Math.floor(seconds % 60);

        if (h > 0) {
            return `${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }
        return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    }

    /**
     * Save playback state to localStorage
     */
    savePlaybackState() {
        const state = {
            currentTime: this.video.currentTime,
            volume: this.state.volume,
            playbackRate: this.state.playbackRate,
            timestamp: Date.now(),
        };

        try {
            localStorage.setItem(this.storageKey, JSON.stringify(state));
        } catch (e) {
            console.warn('Failed to save playback state:', e);
        }
    }

    /**
     * Restore playback state from localStorage
     */
    restorePlaybackState() {
        try {
            const saved = localStorage.getItem(this.storageKey);
            if (saved) {
                const state = JSON.parse(saved);

                // Restore volume
                if (state.volume !== undefined) {
                    this.setVolume(state.volume);
                }

                // Restore playback rate
                if (state.playbackRate !== undefined) {
                    this.setPlaybackRate(state.playbackRate);
                }

                // Restore current time when video is ready
                if (state.currentTime !== undefined) {
                    this.video.addEventListener('loadedmetadata', () => {
                        this.video.currentTime = Math.min(state.currentTime, this.video.duration - 1);
                    }, { once: true });
                }

                console.log('Playback state restored from localStorage');
            }
        } catch (e) {
            console.warn('Failed to restore playback state:', e);
        }
    }

    /**
     * Clear saved playback state
     */
    clearPlaybackState() {
        try {
            localStorage.removeItem(this.storageKey);
        } catch (e) {
            console.warn('Failed to clear playback state:', e);
        }
    }

    /**
     * Merge options
     */
    mergeOptions(defaults, custom) {
        return { ...defaults, ...custom };
    }

    /**
     * Get default options
     */
    getDefaultOptions() {
        return {
            autoplay: false,
            controls: true,
            muted: false,
            loop: false,
            preload: 'metadata',
            volume: 1.0,
            playbackRate: 1.0,
            keyboard: true,
            contextMenu: true,
            mediaId: null,
            persistPlayback: true,
        };
    }

    /**
     * Public API methods
     */

    play() {
        this.video.play();
    }

    pause() {
        this.video.pause();
    }

    getCurrentTime() {
        return this.video.currentTime;
    }

    setCurrentTime(time) {
        this.video.currentTime = time;
    }

    getDuration() {
        return this.video.duration;
    }

    getVolume() {
        return this.video.volume;
    }

    isMuted() {
        return this.video.muted;
    }

    isPlaying() {
        return this.state.playing;
    }
}
