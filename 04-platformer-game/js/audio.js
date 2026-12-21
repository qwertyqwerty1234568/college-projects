/* Синтезатор звуков на Web Audio API. Состояние хранится в localStorage (ironspark_muted). */
(function () {
  "use strict";

  const MUTE_KEY = "ironspark_muted";

  class GameAudio {
    constructor() {
      this.ctx = null;
      this.masterGain = null;
      this.muted = this._loadMute();
    }

    _loadMute() {
      try {
        return localStorage.getItem(MUTE_KEY) === "1";
      } catch (_) {
        return false;
      }
    }

    _saveMute() {
      try {
        localStorage.setItem(MUTE_KEY, this.muted ? "1" : "0");
      } catch (_) {
        // Ошибка доступа к localStorage
      }
    }

    unlock() {
      if (typeof window === "undefined") return;
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;

      if (!this.ctx) {
        try {
          this.ctx = new AudioCtx();
          this.masterGain = this.ctx.createGain();
          this.masterGain.gain.value = this.muted ? 0 : 0.34;
          this.masterGain.connect(this.ctx.destination);
        } catch (_) {
          this.ctx = null;
          return;
        }
      }

      if (this.ctx.state === "suspended") {
        this.ctx.resume().catch(() => {});
      }
    }

    setMuted(muted) {
      this.muted = Boolean(muted);
      this._saveMute();
      if (this.masterGain && this.ctx) {
        const now = this.ctx.currentTime;
        this.masterGain.gain.cancelScheduledValues(now);
        this.masterGain.gain.setTargetAtTime(this.muted ? 0 : 0.34, now, 0.015);
      }
    }

    toggleMute() {
      this.setMuted(!this.muted);
      if (!this.muted) {
        this.unlock();
        this.click();
      }
      return this.muted;
    }

    isMuted() {
      return this.muted;
    }

    _ready() {
      if (this.muted) return false;
      if (!this.ctx) this.unlock();
      if (!this.ctx || !this.masterGain) return false;
      if (this.ctx.state === "suspended") {
        this.ctx.resume().catch(() => {});
      }
      return true;
    }

    _tone(type, freqStart, freqEnd, duration, volume, delay = 0, attack = 0.004) {
      if (!this._ready()) return;
      const now = this.ctx.currentTime + delay;
      const osc = this.ctx.createOscillator();
      const gain = this.ctx.createGain();
      osc.type = type;
      osc.frequency.setValueAtTime(Math.max(24, freqStart), now);
      if (freqEnd !== freqStart) {
        osc.frequency.exponentialRampToValueAtTime(Math.max(24, freqEnd), now + duration);
      }
      gain.gain.setValueAtTime(0.0001, now);
      gain.gain.linearRampToValueAtTime(volume, now + attack);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
      osc.connect(gain);
      gain.connect(this.masterGain);
      osc.start(now);
      osc.stop(now + duration + 0.03);
    }

    _fmMetal(carrierFreq, modRatio, modIndex, duration, volume, delay = 0) {
      if (!this._ready()) return;
      const now = this.ctx.currentTime + delay;
      const carrier = this.ctx.createOscillator();
      const mod = this.ctx.createOscillator();
      const modGain = this.ctx.createGain();
      const gain = this.ctx.createGain();

      carrier.type = "triangle";
      carrier.frequency.setValueAtTime(carrierFreq, now);
      mod.type = "square";
      mod.frequency.setValueAtTime(carrierFreq * modRatio, now);
      modGain.gain.setValueAtTime(modIndex, now);
      modGain.gain.exponentialRampToValueAtTime(4, now + duration);

      gain.gain.setValueAtTime(0.0001, now);
      gain.gain.linearRampToValueAtTime(volume, now + 0.005);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

      mod.connect(modGain);
      modGain.connect(carrier.frequency);
      carrier.connect(gain);
      gain.connect(this.masterGain);

      mod.start(now);
      carrier.start(now);
      mod.stop(now + duration + 0.03);
      carrier.stop(now + duration + 0.03);
    }

    _noise(duration, volume, filterFreq = 1400, filterType = "bandpass", delay = 0) {
      if (!this._ready()) return;
      const sampleRate = this.ctx.sampleRate;
      const length = Math.max(1, Math.floor(sampleRate * duration));
      const buffer = this.ctx.createBuffer(1, length, sampleRate);
      const data = buffer.getChannelData(0);
      for (let i = 0; i < length; i++) {
        data[i] = Math.random() * 2 - 1;
      }

      const now = this.ctx.currentTime + delay;
      const src = this.ctx.createBufferSource();
      src.buffer = buffer;

      const filter = this.ctx.createBiquadFilter();
      filter.type = filterType;
      filter.frequency.setValueAtTime(filterFreq, now);
      filter.Q.setValueAtTime(1.1, now);

      const gain = this.ctx.createGain();
      gain.gain.setValueAtTime(volume, now);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

      src.connect(filter);
      filter.connect(gain);
      gain.connect(this.masterGain);
      src.start(now);
      src.stop(now + duration + 0.02);
    }

    click() {
      // Щелчок интерфейса
      this._tone("square", 780, 320, 0.045, 0.14);
      this._tone("triangle", 1180, 960, 0.03, 0.1, 0.008);
    }

    jump() {
      // Прыжок
      this._tone("square", 185, 420, 0.11, 0.14);
      this._tone("triangle", 260, 610, 0.13, 0.22, 0.01);
    }

    doubleJump() {
      // Двойной прыжок
      this._tone("triangle", 360, 820, 0.12, 0.24);
      this._fmMetal(660, 2.0, 120, 0.12, 0.1, 0.01);
      this._noise(0.11, 0.18, 2800, "highpass");
    }

    land() {
      // Приземление
      this._tone("triangle", 145, 58, 0.07, 0.22);
      this._noise(0.05, 0.11, 740, "lowpass");
    }

    coin(combo = 0) {
      // Сбор шестерни (высота тона растёт с комбо)
      const semitones = Math.min(combo, 10);
      const mult = Math.pow(2, semitones / 12);
      this._fmMetal(740 * mult, 2.42, 160, 0.11, 0.18);
      this._tone("square", 1480 * mult, 1520 * mult, 0.07, 0.08, 0.035);
    }

    gem() {
      // Сбор осколка эфира
      const notes = [587.33, 880, 1174.66, 1760];
      notes.forEach((f, idx) => {
        this._fmMetal(f, 1.5, 95, 0.28, 0.16, idx * 0.05);
        this._tone("sine", f * 2, f * 2.01, 0.18, 0.07, idx * 0.05);
      });
    }

    stomp() {
      // Победа над врагом сверху
      this._tone("square", 280, 95, 0.11, 0.2);
      this._fmMetal(420, 1.9, 180, 0.1, 0.15, 0.015);
      this._noise(0.08, 0.16, 1100, "lowpass");
    }

    chargerHit() {
      // Попадание по броне тарана
      this._fmMetal(290, 2.75, 420, 0.2, 0.24);
      this._tone("sawtooth", 190, 90, 0.16, 0.16);
      this._noise(0.11, 0.2, 2100, "bandpass");
    }

    dashAlert() {
      // Предупреждение перед рывком тарана
      this._tone("sawtooth", 390, 585, 0.12, 0.14);
      this._tone("square", 292, 438, 0.12, 0.09);
      this._tone("sawtooth", 585, 740, 0.14, 0.13, 0.09);
      this._noise(0.18, 0.1, 2600, "highpass", 0.05);
    }

    spring() {
      // Прыжок на паровом поршне
      this._noise(0.22, 0.26, 2100, "bandpass");
      this._tone("triangle", 150, 680, 0.2, 0.28);
      this._tone("square", 220, 880, 0.16, 0.12, 0.02);
    }

    crumble() {
      // Разрушение хрупкой платформы
      this._noise(0.14, 0.22, 3200, "highpass");
      this._fmMetal(520, 3.1, 260, 0.12, 0.11);
      this._noise(0.18, 0.18, 680, "lowpass", 0.04);
    }

    checkpoint() {
      // Активация чекпоинта
      const notes = [440, 554.37, 659.25, 880];
      notes.forEach((f, idx) => {
        this._fmMetal(f, 2.0, 70, 0.24, 0.16, idx * 0.06);
      });
      this._noise(0.12, 0.12, 1800, "highpass");
    }

    hurt() {
      // Получение урона
      this._tone("sawtooth", 210, 68, 0.24, 0.24);
      this._tone("square", 155, 58, 0.2, 0.14, 0.025);
      this._noise(0.15, 0.22, 950, "bandpass");
    }

    levelClear() {
      // Завершение сектора
      const chord = [
        { f: 440, d: 0.14, t: 0.0 },
        { f: 554.37, d: 0.14, t: 0.1 },
        { f: 659.25, d: 0.14, t: 0.2 },
        { f: 880, d: 0.42, t: 0.3 },
        { f: 1108.73, d: 0.56, t: 0.46 },
        { f: 1318.51, d: 0.62, t: 0.46 },
      ];
      chord.forEach((n) => {
        this._fmMetal(n.f, 2.0, 80, n.d, 0.17, n.t);
        this._tone("triangle", n.f * 0.5, n.f * 0.5, n.d * 1.1, 0.14, n.t);
      });
    }

    victory() {
      // Победа в игре
      const fanfare = [
        { f: 440, d: 0.15, t: 0.0 },
        { f: 554.37, d: 0.15, t: 0.12 },
        { f: 659.25, d: 0.15, t: 0.24 },
        { f: 880, d: 0.22, t: 0.36 },
        { f: 739.99, d: 0.14, t: 0.58 },
        { f: 880, d: 0.16, t: 0.72 },
        { f: 1108.73, d: 0.7, t: 0.9 },
        { f: 1318.51, d: 0.7, t: 0.9 },
        { f: 1760, d: 0.55, t: 1.02 },
      ];
      fanfare.forEach((n) => {
        this._fmMetal(n.f, 1.5, 90, n.d, 0.16, n.t);
        this._tone("triangle", n.f * 0.5, n.f * 0.5, n.d * 1.08, 0.15, n.t);
      });
    }
  }

  window.GameAudio = new GameAudio();
})();
