/**
 * Pvidheop WebRTC Client
 * 
 * Low-latency live streaming with WebRTC
 * Supports peer-to-peer connections and adaptive bitrate
 */

class PvidheopWebRTCClient {
    constructor(config = {}) {
        this.config = {
            signalingServer: config.signalingServer || 'ws://localhost:8080',
            iceServers: config.iceServers || [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' },
            ],
            video: config.video !== false,
            audio: config.audio !== false,
            ...config
        };

        this.peerConnections = new Map();
        this.localStream = null;
        this.signalingSocket = null;
        this.stats = {
            bytesReceived: 0,
            bytesSent: 0,
            packetsLost: 0,
            jitter: 0,
            roundTripTime: 0,
        };
    }

    /**
     * Initialize WebRTC client
     */
    async init() {
        try {
            // Get local media stream
            if (this.config.video || this.config.audio) {
                this.localStream = await navigator.mediaDevices.getUserMedia({
                    video: this.config.video ? {
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } : false,
                    audio: this.config.audio ? {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true
                    } : false
                });
            }

            // Connect to signaling server
            this.connectSignaling();

            console.log('WebRTC client initialized');
            return true;
        } catch (error) {
            console.error('Failed to initialize WebRTC client:', error);
            throw error;
        }
    }

    /**
     * Connect to signaling server
     */
    connectSignaling() {
        this.signalingSocket = new WebSocket(this.config.signalingServer);

        this.signalingSocket.addEventListener('open', () => {
            console.log('Connected to signaling server');
            this.emit('signaling:connected');
        });

        this.signalingSocket.addEventListener('message', (event) => {
            this.handleSignalingMessage(JSON.parse(event.data));
        });

        this.signalingSocket.addEventListener('close', () => {
            console.log('Disconnected from signaling server');
            this.emit('signaling:disconnected');
        });

        this.signalingSocket.addEventListener('error', (error) => {
            console.error('Signaling error:', error);
            this.emit('signaling:error', error);
        });
    }

    /**
     * Handle signaling message
     */
    handleSignalingMessage(message) {
        switch (message.type) {
            case 'offer':
                this.handleOffer(message.peerId, message.sdp);
                break;
            case 'answer':
                this.handleAnswer(message.peerId, message.sdp);
                break;
            case 'ice-candidate':
                this.handleICECandidate(message.peerId, message.candidate);
                break;
            case 'peer-joined':
                this.emit('peer:joined', message.peerId);
                break;
            case 'peer-left':
                this.handlePeerLeft(message.peerId);
                break;
        }
    }

    /**
     * Create peer connection
     */
    async createPeerConnection(peerId) {
        try {
            const peerConnection = new RTCPeerConnection({
                iceServers: this.config.iceServers
            });

            // Add local stream
            if (this.localStream) {
                this.localStream.getTracks().forEach(track => {
                    peerConnection.addTrack(track, this.localStream);
                });
            }

            // Handle remote stream
            peerConnection.addEventListener('track', (event) => {
                console.log('Received remote track:', event.track.kind);
                this.emit('track:received', {
                    peerId,
                    stream: event.streams[0],
                    track: event.track
                });
            });

            // Handle ICE candidates
            peerConnection.addEventListener('icecandidate', (event) => {
                if (event.candidate) {
                    this.sendSignalingMessage({
                        type: 'ice-candidate',
                        peerId,
                        candidate: event.candidate
                    });
                }
            });

            // Handle connection state changes
            peerConnection.addEventListener('connectionstatechange', () => {
                console.log('Connection state:', peerConnection.connectionState);
                this.emit('connection:state-changed', {
                    peerId,
                    state: peerConnection.connectionState
                });

                if (peerConnection.connectionState === 'failed' ||
                    peerConnection.connectionState === 'disconnected') {
                    this.closePeerConnection(peerId);
                }
            });

            // Monitor stats
            this.monitorPeerStats(peerId, peerConnection);

            this.peerConnections.set(peerId, peerConnection);
            return peerConnection;
        } catch (error) {
            console.error('Failed to create peer connection:', error);
            throw error;
        }
    }

    /**
     * Create and send offer
     */
    async createOffer(peerId) {
        try {
            const peerConnection = await this.createPeerConnection(peerId);

            const offer = await peerConnection.createOffer({
                offerToReceiveAudio: true,
                offerToReceiveVideo: true
            });

            await peerConnection.setLocalDescription(offer);

            this.sendSignalingMessage({
                type: 'offer',
                peerId,
                sdp: offer.sdp
            });

            console.log('Offer sent to peer:', peerId);
        } catch (error) {
            console.error('Failed to create offer:', error);
            throw error;
        }
    }

    /**
     * Handle offer
     */
    async handleOffer(peerId, sdp) {
        try {
            let peerConnection = this.peerConnections.get(peerId);
            if (!peerConnection) {
                peerConnection = await this.createPeerConnection(peerId);
            }

            await peerConnection.setRemoteDescription(new RTCSessionDescription({
                type: 'offer',
                sdp
            }));

            const answer = await peerConnection.createAnswer();
            await peerConnection.setLocalDescription(answer);

            this.sendSignalingMessage({
                type: 'answer',
                peerId,
                sdp: answer.sdp
            });

            console.log('Answer sent to peer:', peerId);
        } catch (error) {
            console.error('Failed to handle offer:', error);
            throw error;
        }
    }

    /**
     * Handle answer
     */
    async handleAnswer(peerId, sdp) {
        try {
            const peerConnection = this.peerConnections.get(peerId);
            if (!peerConnection) {
                throw new Error('Peer connection not found');
            }

            await peerConnection.setRemoteDescription(new RTCSessionDescription({
                type: 'answer',
                sdp
            }));

            console.log('Answer received from peer:', peerId);
        } catch (error) {
            console.error('Failed to handle answer:', error);
            throw error;
        }
    }

    /**
     * Handle ICE candidate
     */
    async handleICECandidate(peerId, candidate) {
        try {
            const peerConnection = this.peerConnections.get(peerId);
            if (!peerConnection) {
                return;
            }

            await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
        } catch (error) {
            console.error('Failed to add ICE candidate:', error);
        }
    }

    /**
     * Handle peer left
     */
    handlePeerLeft(peerId) {
        this.closePeerConnection(peerId);
        this.emit('peer:left', peerId);
    }

    /**
     * Close peer connection
     */
    closePeerConnection(peerId) {
        const peerConnection = this.peerConnections.get(peerId);
        if (peerConnection) {
            peerConnection.close();
            this.peerConnections.delete(peerId);
        }
    }

    /**
     * Monitor peer statistics
     */
    monitorPeerStats(peerId, peerConnection) {
        const interval = setInterval(async () => {
            try {
                const stats = await peerConnection.getStats();
                const statsReport = this.parseStats(stats);

                this.emit('stats:updated', {
                    peerId,
                    stats: statsReport
                });

                if (peerConnection.connectionState === 'closed' ||
                    peerConnection.connectionState === 'failed') {
                    clearInterval(interval);
                }
            } catch (error) {
                console.error('Failed to get stats:', error);
                clearInterval(interval);
            }
        }, 1000);
    }

    /**
     * Parse WebRTC stats
     */
    parseStats(stats) {
        const report = {
            video: {},
            audio: {},
            connection: {}
        };

        stats.forEach(stat => {
            if (stat.type === 'inbound-rtp') {
                if (stat.mediaType === 'video') {
                    report.video.bytesReceived = stat.bytesReceived;
                    report.video.packetsLost = stat.packetsLost;
                    report.video.jitter = stat.jitter;
                    report.video.frameRate = stat.framesPerSecond;
                } else if (stat.mediaType === 'audio') {
                    report.audio.bytesReceived = stat.bytesReceived;
                    report.audio.packetsLost = stat.packetsLost;
                    report.audio.jitter = stat.jitter;
                }
            } else if (stat.type === 'candidate-pair' && stat.state === 'succeeded') {
                report.connection.roundTripTime = stat.currentRoundTripTime;
                report.connection.availableOutgoingBitrate = stat.availableOutgoingBitrate;
            }
        });

        return report;
    }

    /**
     * Send signaling message
     */
    sendSignalingMessage(message) {
        if (this.signalingSocket && this.signalingSocket.readyState === WebSocket.OPEN) {
            this.signalingSocket.send(JSON.stringify(message));
        }
    }

    /**
     * Get local stream
     */
    getLocalStream() {
        return this.localStream;
    }

    /**
     * Get remote stream
     */
    getRemoteStream(peerId) {
        const peerConnection = this.peerConnections.get(peerId);
        if (!peerConnection) {
            return null;
        }

        const remoteStreams = peerConnection.getRemoteStreams();
        return remoteStreams.length > 0 ? remoteStreams[0] : null;
    }

    /**
     * Mute audio
     */
    muteAudio(mute = true) {
        if (this.localStream) {
            this.localStream.getAudioTracks().forEach(track => {
                track.enabled = !mute;
            });
        }
    }

    /**
     * Mute video
     */
    muteVideo(mute = true) {
        if (this.localStream) {
            this.localStream.getVideoTracks().forEach(track => {
                track.enabled = !mute;
            });
        }
    }

    /**
     * Close all connections
     */
    close() {
        this.peerConnections.forEach((peerConnection) => {
            peerConnection.close();
        });
        this.peerConnections.clear();

        if (this.localStream) {
            this.localStream.getTracks().forEach(track => {
                track.stop();
            });
        }

        if (this.signalingSocket) {
            this.signalingSocket.close();
        }
    }

    /**
     * Event emitter
     */
    on(event, callback) {
        if (!this._listeners) {
            this._listeners = {};
        }
        if (!this._listeners[event]) {
            this._listeners[event] = [];
        }
        this._listeners[event].push(callback);
    }

    emit(event, data) {
        if (!this._listeners || !this._listeners[event]) {
            return;
        }
        this._listeners[event].forEach(callback => {
            callback(data);
        });
    }
}
