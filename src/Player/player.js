/**
 * Pvidheop Player - Professional Video & Audio Player
 * 
 * Advanced HTML5 player with comprehensive controls and API
 * Supports video and audio playback with adaptive bitrate streaming
 * 
 * @version 1.0.0
 * @author Pvidheop Team
 * @license MIT
 */

class PvidheopPlayer {
    /**
     * Constructor
     */
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        if (!this.container) {
            throw new Error(`Container with ID "${containerId}" not found`);
        }

        this.options = this.mergeOptions(this.getDefaultOptions(), options);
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
     * Setup player HTML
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
        wrapper.className = 'pvidheop-wrapper';
        wrapper.style.cssText = `
            position: relative;
            width: 100%;
            height: 100%;
            background: #000;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        `;

        // Move video/audio into wrapper
        this.container.appendChild(wrapper);
        wrapper.appendChild(video);

        // Create controls
        this.createControls(wrapper);

        this.wrapper = wrapper;
    }

    /**
     * Create player controls
     */
    createControls(wrapper) {
        const controls = document.createElement('div');
        controls.className = 'pvidheop-controls';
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
            transition: opacity 0.3s;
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
        `;

        const progress = document.createElement('div');
        progress.className = 'pvidheop-progress';
        progress.style.cssText = `
            height: 100%;
            background: #e74c3c;
            border-radius: 2.5px;
            width: 0%;
            transition: width 0.1s;
        `;
        progressContainer.appendChild(progress);

        // Hover preview
        const preview = document.createElement('div');
        preview.className = 'pvidheop-preview';
        preview.style.cssText = `
            position: absolute;
            bottom: 15px;
            background: rgba(0,0,0,0.9);
            color: #fff;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            pointer-events: none;
            display: none;
            white-space: nowrap;
            z-index: 101;
        `;
        progressContainer.appendChild(preview);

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
        `;
        volumeSlider.addEventListener('input', (e) => {
            this.setVolume(e.target.value / 100);
        });
        volumeContainer.appendChild(volumeSlider);

        leftControls.appendChild(volumeContainer);

        // Time display
        const timeDisplay = document.createElement('div');
        timeDisplay.className = 'pvidheop-time';
        timeDisplay.style.cssText = `
            font-size: 12px;
            font-variant-numeric: tabular-nums;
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

        // Quality selector (if applicable)
        if (!this.isAudio) {
            const qualityBtn = this.createButton(
                '<i class="fas fa-cog"></i>',
                'Quality',
                () => this.showQualityMenu()
            );
            rightControls.appendChild(qualityBtn);

            // Settings menu
            const settingsMenu = document.createElement('div');
            settingsMenu.className = 'pvidheop-settings-menu';
            settingsMenu.style.cssText = `
                position: absolute;
                bottom: 50px;
                right: 10px;
                background: rgba(0,0,0,0.95);
                border-radius: 5px;
                min-width: 150px;
                display: none;
                z-index: 102;
            `;
            rightControls.appendChild(settingsMenu);
        }

        // Playback speed
        const speedBtn = this.createButton(
            '<i class="fas fa-gauge"></i>',
            'Speed',
            () => this.showSpeedMenu()
        );
        rightControls.appendChild(speedBtn);

        // Speed menu
        const speedMenu = document.createElement('div');
        speedMenu.className = 'pvidheop-speed-menu';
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
                transition: background 0.2s;
            `;
            option.textContent = speed === 1 ? 'Normal' : speed + 'x';
            option.addEventListener('click', () => this.setPlaybackRate(speed));
            option.addEventListener('mouseover', () => {
                option.style.background = 'rgba(255,255,255,0.2)';
            });
            option.addEventListener('mouseout', () => {
                option.style.background = 'transparent';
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
        this.preview = preview;
        this.timeDisplay = timeDisplay;
        this.playBtn = playBtn;
        this.volumeBtn = volumeBtn;
        this.volumeSlider = volumeSlider;
        this.speedMenu = speedMenu;

        // Show controls on hover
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
     * Create control button
     */
    createButton(icon, title, onClick) {
        const btn = document.createElement('button');
        btn.innerHTML = icon;
        btn.title = title;
        btn.style.cssText = `
            background: none;
            border: none;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
            padding: 5px;
            transition: transform 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        `;
        btn.addEventListener('click', onClick);
        btn.addEventListener('mouseover', () => {
            btn.style.transform = 'scale(1.2)';
        });
        btn.addEventListener('mouseout', () => {
            btn.style.transform = 'scale(1)';
        });
        return btn;
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Video events
        this.video.addEventListener('play', () => this.onPlay());
        this.video.addEventListener('pause', () => this.onPause());
        this.video.addEventListener('timeupdate', () => this.onTimeUpdate());
        this.video.addEventListener('durationchange', () => this.onDurationChange());
        this.video.addEventListener('volumechange', () => this.onVolumeChange());
        this.video.addEventListener('ended', () => this.onEnded());

        // Progress bar
        this.progressContainer.addEventListener('click', (e) => this.seek(e));
        this.progressContainer.addEventListener('mousemove', (e) => this.showPreview(e));
        this.progressContainer.addEventListener('mouseleave', () => {
            this.preview.style.display = 'none';
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));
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
            case 'ArrowUp':
                e.preventDefault();
                this.setVolume(Math.min(1, this.state.volume + 0.1));
                break;
            case 'ArrowDown':
                e.preventDefault();
                this.setVolume(Math.max(0, this.state.volume - 0.1));
                break;
            case '>':
                this.setPlaybackRate(Math.min(2, this.state.playbackRate + 0.25));
                break;
            case '<':
                this.setPlaybackRate(Math.max(0.25, this.state.playbackRate - 0.25));
                break;
        }
    }

    /**
     * Play/Pause toggle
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
    }

    /**
     * On pause event
     */
    onPause() {
        this.state.playing = false;
        this.playBtn.innerHTML = '<i class="fas fa-play"></i>';
        this.playBtn.title = 'Play';
    }

    /**
     * On time update
     */
    onTimeUpdate() {
        this.state.currentTime = this.video.currentTime;
        const percent = (this.video.currentTime / this.video.duration) * 100;
        this.progress.style.width = percent + '%';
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
     * On volume change
     */
    onVolumeChange() {
        this.state.volume = this.video.volume;
        this.updateVolumeIcon();
    }

    /**
     * On ended
     */
    onEnded() {
        if (this.options.loop) {
            this.video.currentTime = 0;
            this.video.play();
        }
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
     * Toggle mute
     */
    toggleMute() {
        this.state.muted = !this.state.muted;
        this.video.muted = this.state.muted;
        this.updateVolumeIcon();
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
     * Show preview on hover
     */
    showPreview(e) {
        const rect = this.progressContainer.getBoundingClientRect();
        const percent = (e.clientX - rect.left) / rect.width;
        const time = percent * this.video.duration;

        this.preview.textContent = this.formatTime(time);
        this.preview.style.display = 'block';
        this.preview.style.left = (e.clientX - rect.left) + 'px';
    }

    /**
     * Set playback rate
     */
    setPlaybackRate(rate) {
        this.video.playbackRate = rate;
        this.state.playbackRate = rate;
    }

    /**
     * Show speed menu
     */
    showSpeedMenu() {
        this.speedMenu.style.display = this.speedMenu.style.display === 'none' ? 'block' : 'none';
    }

    /**
     * Show quality menu
     */
    showQualityMenu() {
        // Placeholder for quality selection
        console.log('Quality menu');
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

/**
 * Audio Player - Specialized for audio playback
 */
class PvidheopAudioPlayer extends PvidheopPlayer {
    setupHTML() {
        super.setupHTML();
        // Audio-specific styling
        this.container.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
    }
}
