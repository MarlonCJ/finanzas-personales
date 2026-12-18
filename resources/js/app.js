import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Motor de sonidos sintetizados de Fynanzia (100% offline con Web Audio API)
const FynanziaSound = (() => {
    let ctx = null;

    function getContext() {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!ctx) ctx = new AudioCtx();
        if (ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }
        return ctx;
    }

    function isEnabled() {
        const stored = localStorage.getItem('fynanzia_sound');
        if (stored !== null) return stored === '1';
        const attr = document.documentElement.getAttribute('data-sound');
        return attr !== '0';
    }

    function setEnabled(enabled) {
        localStorage.setItem('fynanzia_sound', enabled ? '1' : '0');
        document.documentElement.setAttribute('data-sound', enabled ? '1' : '0');
        window.dispatchEvent(new CustomEvent('fynanzia-sound-changed', { detail: { enabled } }));
    }

    function playTone(freq, startOffset, duration, volume = 0.06, type = 'sine', endFreq = null) {
        const audio = getContext();
        if (!audio) return;
        const now = audio.currentTime + startOffset;
        const osc = audio.createOscillator();
        const gain = audio.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, now);
        if (endFreq !== null) {
            osc.frequency.exponentialRampToValueAtTime(endFreq, now + duration);
        }
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.linearRampToValueAtTime(volume, now + 0.012);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        osc.connect(gain);
        gain.connect(audio.destination);
        osc.start(now);
        osc.stop(now + duration + 0.02);
    }

    return {
        isEnabled,
        setEnabled,
        toggle() {
            const next = !isEnabled();
            setEnabled(next);
            if (next) this.click();
            return next;
        },
        click() {
            if (!isEnabled()) return;
            playTone(620, 0, 0.05, 0.04, 'triangle', 840);
        },
        notify() {
            if (!isEnabled()) return;
            playTone(880, 0, 0.09, 0.05, 'sine');
            playTone(1174.66, 0.07, 0.14, 0.045, 'sine');
        },
        success() {
            if (!isEnabled()) return;
            playTone(523.25, 0, 0.11, 0.055, 'sine');
            playTone(659.25, 0.08, 0.12, 0.055, 'sine');
            playTone(783.99, 0.16, 0.18, 0.06, 'sine');
        },
        error() {
            if (!isEnabled()) return;
            playTone(340, 0, 0.14, 0.065, 'sawtooth', 260);
            playTone(250, 0.13, 0.2, 0.06, 'sawtooth', 190);
        },
        installSuccess() {
            // Sonido de confirmación de instalación exitosa (siempre suena al instalar)
            playTone(523.25, 0.0, 0.14, 0.07, 'sine');
            playTone(659.25, 0.11, 0.14, 0.07, 'sine');
            playTone(783.99, 0.22, 0.16, 0.075, 'sine');
            playTone(1046.5, 0.34, 0.32, 0.08, 'sine');
        },
        installError() {
            // Sonido de alerta si la instalación falló
            playTone(392.0, 0.0, 0.16, 0.075, 'triangle', 310);
            playTone(293.66, 0.16, 0.18, 0.075, 'triangle', 220);
            playTone(220.0, 0.34, 0.28, 0.07, 'triangle', 165);
        },
    };
})();

window.FynanziaSound = FynanziaSound;

// Sonido táctil sutil al hacer clic en botones y enlaces de navegación
document.addEventListener('click', (event) => {
    const target = event.target?.closest?.('button, a, [role="button"], label[data-sound-click]');
    if (!target || target.disabled) return;
    if (target.dataset.noSound === '1') return;
    FynanziaSound.click();
});

// Registro seguro de Service Worker (PWA)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Captura del evento nativo de instalación PWA (Windows/Mac/Android)
window.__pwaInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    window.__pwaInstallPrompt = event;
    window.dispatchEvent(new CustomEvent('pwa-install-available'));
});

window.addEventListener('appinstalled', () => {
    window.__pwaInstallPrompt = null;
    window.dispatchEvent(new CustomEvent('pwa-installed'));
});

Alpine.start();
