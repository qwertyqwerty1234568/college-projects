/* Игровой движок: фиксированный шаг физики (60 Гц), ИИ врагов, частицы и рендер Canvas */
(function () {
  "use strict";

  const LEVELS = window.GAME_LEVELS || [];
  const AudioFX = window.GameAudio;

  const SAVE_KEY = "ironspark_save_v1";

  /* Константы физики (должны совпадать с расчётами в js/levels.js) */
  const PHYSICS = {
    FIXED_DT: 1 / 60,
    MAX_FRAME_DT: 0.05,
    GRAVITY: 1580,
    FALL_MULT: 1.15,
    APEX_MULT: 0.85,
    APEX_VY: 90,
    MAX_FALL: 900,

    PLAYER_W: 28,
    PLAYER_H: 40,
    MOVE_SPEED: 295,
    GROUND_ACCEL: 2400,
    GROUND_DECEL: 2600,
    AIR_ACCEL: 1850,
    AIR_DRAG: 900,

    JUMP_VEL: -610,
    DOUBLE_JUMP_VEL: -565,
    JUMP_CUT_VY: -220,
    JUMP_CUT_MULT: 0.52,
    COYOTE_TIME: 0.11,
    JUMP_BUFFER: 0.12,

    STOMP_VEL: -470,
    STOMP_HOLD_VEL: -610,
    HURT_INVULN: 1.35,
    MAX_HEARTS: 3,

    CRUMBLE_FUSE: 0.62,
    SPRING_DEFAULT: 860,
  };

  /* Палитры трёх биомов */
  const BIOMES = {
    terraces: {
      skyTop: "#4B2B31",
      skyMid: "#A85D44",
      skyBottom: "#ECC093",
      sunColor: "#FFE2AE",
      sunGlow: "rgba(244, 173, 102, 0.36)",
      cloudColor: "rgba(240, 200, 168, 0.42)",
      cloudShadow: "rgba(110, 58, 52, 0.45)",
      farSil: "#7B4540",
      midSil: "#5A3331",
      nearSil: "#3D2223",
      platTop: "#D98C52",
      platTopHighlight: "#F5C28A",
      platTopDark: "#7D4427",
      platBody: "#8F4E35",
      platBodyDark: "#532B20",
      platGrid: "rgba(38, 16, 12, 0.36)",
      platRivet: "#E5B076",
      onewayTop: "#C78349",
      onewayBody: "#473028",
      crumbleFrame: "#C9894E",
      crumbleGlass: "#6E858C",
      ambientType: "dust",
      beetleShell: "#B86636",
      beetleDark: "#68331B",
      beetleHighlight: "#F0AA6D",
    },
    aqueduct: {
      skyTop: "#16242D",
      skyMid: "#2B4652",
      skyBottom: "#62828A",
      sunColor: "#D6ECEE",
      sunGlow: "rgba(148, 212, 218, 0.25)",
      cloudColor: "rgba(130, 164, 172, 0.34)",
      cloudShadow: "rgba(22, 38, 46, 0.58)",
      farSil: "#2C454F",
      midSil: "#20343C",
      nearSil: "#16252B",
      platTop: "#5C8A82",
      platTopHighlight: "#9CD1C5",
      platTopDark: "#2E4C4A",
      platBody: "#3C5359",
      platBodyDark: "#223136",
      platGrid: "rgba(12, 22, 26, 0.44)",
      platRivet: "#9ABFB8",
      onewayTop: "#4B7975",
      onewayBody: "#26363B",
      crumbleFrame: "#8DA8A6",
      crumbleGlass: "#5CA8B3",
      ambientType: "rain",
      beetleShell: "#4E827D",
      beetleDark: "#244240",
      beetleHighlight: "#8FD6CC",
    },
    clocktower: {
      skyTop: "#1B1020",
      skyMid: "#2D1831",
      skyBottom: "#522B3B",
      sunColor: "#F2C882",
      sunGlow: "rgba(212, 154, 74, 0.28)",
      cloudColor: "rgba(98, 56, 78, 0.34)",
      cloudShadow: "rgba(24, 12, 26, 0.58)",
      farSil: "#2A172D",
      midSil: "#1F1123",
      nearSil: "#150B18",
      platTop: "#D49A4A",
      platTopHighlight: "#F7D388",
      platTopDark: "#70491E",
      platBody: "#332638",
      platBodyDark: "#1B131F",
      platGrid: "rgba(10, 6, 12, 0.55)",
      platRivet: "#E3AF62",
      onewayTop: "#BD873E",
      onewayBody: "#261B2B",
      crumbleFrame: "#D49A4A",
      crumbleGlass: "#6E5570",
      ambientType: "spark",
      beetleShell: "#9E6A3A",
      beetleDark: "#4E3019",
      beetleHighlight: "#F2C374",
    },
  };

  /* Вспомогательные функции */
  function clamp(v, min, max) {
    return v < min ? min : v > max ? max : v;
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function rectsOverlap(ax, ay, aw, ah, bx, by, bw, bh) {
    return ax < bx + bw && ax + aw > bx && ay < by + bh && ay + ah > by;
  }

  function formatTime(sec) {
    const s = Math.max(0, Math.floor(sec));
    const m = Math.floor(s / 60);
    const rem = s % 60;
    return `${String(m).padStart(2, "0")}:${String(rem).padStart(2, "0")}`;
  }

  function defaultSave() {
    const levels = {};
    LEVELS.forEach((lvl, i) => {
      levels[lvl.id] = {
        unlocked: i === 0,
        cleared: false,
        bestCoins: 0,
        bestGems: 0,
        bestTime: null,
      };
    });
    return {
      bestScore: 0,
      levels,
    };
  }

  function loadSave() {
    const base = defaultSave();
    try {
      const raw = localStorage.getItem(SAVE_KEY);
      if (!raw) return base;
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === "object") {
        base.bestScore = Number(parsed.bestScore) || 0;
        if (parsed.levels && typeof parsed.levels === "object") {
          LEVELS.forEach((lvl, i) => {
            const entry = parsed.levels[lvl.id];
            if (entry && typeof entry === "object") {
              base.levels[lvl.id] = {
                unlocked: i === 0 ? true : Boolean(entry.unlocked),
                cleared: Boolean(entry.cleared),
                bestCoins: Number(entry.bestCoins) || 0,
                bestGems: Number(entry.bestGems) || 0,
                bestTime: entry.bestTime != null ? Number(entry.bestTime) : null,
              };
            }
          });
        }
      }
    } catch (_) {
      // Повреждённые данные в localStorage
    }
    return base;
  }

  function writeSave(save) {
    try {
      localStorage.setItem(SAVE_KEY, JSON.stringify(save));
    } catch (_) {
      // Ошибка записи в localStorage
    }
  }

  function createSeededRandom(seed) {
    let s = seed >>> 0;
    return () => {
      s = (s * 1664525 + 1013904223) >>> 0;
      return s / 4294967296;
    };
  }

  /* Элементы DOM */
  const canvas = document.getElementById("game-canvas");
  const ctx = canvas.getContext("2d");

  const ui = {
    hud: document.getElementById("hud"),
    hudHearts: document.getElementById("hud-hearts"),
    hudCogs: document.getElementById("hud-cogs"),
    hudShards: document.getElementById("hud-shards"),
    hudSectorCode: document.getElementById("hud-sector-code"),
    hudLevelName: document.getElementById("hud-level-name"),
    hudScore: document.getElementById("hud-score"),
    btnMute: document.getElementById("btn-mute"),
    iconSoundOn: document.getElementById("icon-sound-on"),
    iconSoundOff: document.getElementById("icon-sound-off"),
    btnRestartHud: document.getElementById("btn-restart-hud"),
    btnPause: document.getElementById("btn-pause"),

    overlayMenu: document.getElementById("overlay-menu"),
    menuBestScore: document.getElementById("menu-best-score"),
    menuTotalShards: document.getElementById("menu-total-shards"),
    sectorGrid: document.getElementById("sector-grid"),
    btnPlay: document.getElementById("btn-play"),
    btnMenuMute: document.getElementById("btn-menu-mute"),

    overlayPause: document.getElementById("overlay-pause"),
    pauseLevelInfo: document.getElementById("pause-level-info"),
    pauseScore: document.getElementById("pause-score"),
    pauseCogs: document.getElementById("pause-cogs"),
    pauseShards: document.getElementById("pause-shards"),
    btnResume: document.getElementById("btn-resume"),
    btnPauseRestart: document.getElementById("btn-pause-restart"),
    btnPauseMenu: document.getElementById("btn-pause-menu"),

    overlayComplete: document.getElementById("overlay-complete"),
    completeTitle: document.getElementById("complete-title"),
    completeSubtitle: document.getElementById("complete-subtitle"),
    completeShardStars: document.getElementById("complete-shard-stars"),
    completeScore: document.getElementById("complete-score"),
    completeCogs: document.getElementById("complete-cogs"),
    completeTime: document.getElementById("complete-time"),
    completeNewRecord: document.getElementById("complete-new-record"),
    btnNextLevel: document.getElementById("btn-next-level"),
    btnCompleteReplay: document.getElementById("btn-complete-replay"),
    btnCompleteMenu: document.getElementById("btn-complete-menu"),

    overlayGameOver: document.getElementById("overlay-gameover"),
    gameoverDesc: document.getElementById("gameover-desc"),
    gameoverScore: document.getElementById("gameover-score"),
    gameoverBest: document.getElementById("gameover-best"),
    gameoverCogs: document.getElementById("gameover-cogs"),
    btnGameOverRetry: document.getElementById("btn-gameover-retry"),
    btnGameOverMenu: document.getElementById("btn-gameover-menu"),

    overlayVictory: document.getElementById("overlay-victory"),
    victoryScore: document.getElementById("victory-score"),
    victoryBest: document.getElementById("victory-best"),
    victoryShards: document.getElementById("victory-shards"),
    victoryNewRecord: document.getElementById("victory-new-record"),
    btnVictoryReplay: document.getElementById("btn-victory-replay"),
    btnVictoryMenu: document.getElementById("btn-victory-menu"),

    touchControls: document.getElementById("touch-controls"),
    touchLeft: document.getElementById("touch-left"),
    touchRight: document.getElementById("touch-right"),
    touchJump: document.getElementById("touch-jump"),

    toastBanner: document.getElementById("toast-banner"),
  };

  /* Основной класс игры */
  class IronSparkGame {
    constructor() {
      this.save = loadSave();
      this.state = "menu"; // menu | playing | paused | complete | gameover | victory
      this.selectedLevelIndex = 0;
      this.currentLevelIndex = 0;
      this.levelDef = LEVELS[0];
      this.biome = BIOMES.terraces;

      // Размеры viewport и DPR
      this.cssW = 1280;
      this.cssH = 720;
      this.dpr = 1;
      this.camScale = 1;
      this.worldViewW = 1066;
      this.worldViewH = 600;

      // Камера
      this.camX = 0;
      this.camY = 0;
      this.shakeTime = 0;
      this.shakeAmp = 0;

      // Глобальное время и цикл
      this.time = 0;
      this.levelTime = 0;
      this.lastFrame = 0;
      this.accumulator = 0;
      this.hitstopTimer = 0;

      // Счёт и прогресс сессии
      this.score = 0;
      this.totalRunScore = 0;
      this.coinCombo = 0;
      this.coinComboTimer = 0;
      this.coinsCollected = 0;
      this.gemsCollected = 0;
      this.respawnFade = 0;

      // Ввод
      this.input = {
        left: false,
        right: false,
        jumpHeld: false,
        jumpPressed: false,
        jumpReleased: false,
      };
      this.keyState = {
        left: false,
        right: false,
        jump: false,
      };
      this.touchState = {
        left: false,
        right: false,
        jump: false,
      };
      this.isTouchDevice =
        "ontouchstart" in window || navigator.maxTouchPoints > 0;

      // Игровые сущности
      this.platforms = [];
      this.springs = [];
      this.spikes = [];
      this.checkpoints = [];
      this.coins = [];
      this.gems = [];
      this.enemies = [];
      this.decorations = [];
      this.goal = { x: 0, y: 0 };

      this.particles = [];
      this.floatingTexts = [];
      this.ambientParticles = [];
      this.bgGears = [];
      this.clouds = [];
      this.rainStreaks = [];

      this.player = this._createPlayer(0, 0);
      this.spawnPoint = { x: 0, y: 0 };

      this._bindEvents();
      this._handleResize();
      this._loadLevelData(0, true);
      this._updateMuteUI();
      this._renderMenuUI();
      this._showOverlay("menu");

      this.lastFrame = performance.now();
      requestAnimationFrame((ts) => this._loop(ts));
    }

    _createPlayer(x, y) {
      return {
        x,
        y,
        w: PHYSICS.PLAYER_W,
        h: PHYSICS.PLAYER_H,
        vx: 0,
        vy: 0,
        facing: 1,
        onGround: false,
        groundPlatform: null,
        coyoteTimer: 0,
        jumpBufferTimer: 0,
        doubleJumpReady: true,
        hearts: PHYSICS.MAX_HEARTS,
        invulnTimer: 0,
        scaleX: 1,
        scaleY: 1,
        runCycle: 0,
        keyAngle: 0,
        steamTimer: 0,
        alive: true,
      };
    }

    /* События и ввод */
    _bindEvents() {
      window.addEventListener("resize", () => this._handleResize());

      window.addEventListener("keydown", (e) => {
        if (["ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown", "Space"].includes(e.code)) {
          e.preventDefault();
        }
        AudioFX.unlock();

        if (e.code === "KeyM" && !e.repeat) {
          this.toggleMute();
          return;
        }

        if ((e.code === "KeyP" || e.code === "Escape") && !e.repeat) {
          if (this.state === "playing") {
            this.pauseGame();
          } else if (this.state === "paused") {
            this.resumeGame();
          }
          return;
        }

        if (e.code === "KeyR" && !e.repeat) {
          if (this.state === "playing" || this.state === "paused" || this.state === "gameover") {
            this.startLevel(this.currentLevelIndex, false);
          }
          return;
        }

        if (e.code === "Enter" && !e.repeat) {
          if (this.state === "menu") {
            this.startLevel(this.selectedLevelIndex, true);
            return;
          }
          if (this.state === "complete") {
            this.nextLevel();
            return;
          }
          if (this.state === "gameover") {
            this.startLevel(this.currentLevelIndex, false);
            return;
          }
        }

        if (e.code === "ArrowLeft" || e.code === "KeyA") this.keyState.left = true;
        if (e.code === "ArrowRight" || e.code === "KeyD") this.keyState.right = true;
        if (e.code === "ArrowUp" || e.code === "KeyW" || e.code === "Space") {
          if (!this.keyState.jump) {
            this.input.jumpPressed = true;
          }
          this.keyState.jump = true;
        }
      });

      window.addEventListener("keyup", (e) => {
        if (e.code === "ArrowLeft" || e.code === "KeyA") this.keyState.left = false;
        if (e.code === "ArrowRight" || e.code === "KeyD") this.keyState.right = false;
        if (e.code === "ArrowUp" || e.code === "KeyW" || e.code === "Space") {
          if (this.keyState.jump && !this.touchState.jump) {
            this.input.jumpReleased = true;
          }
          this.keyState.jump = false;
        }
      });

      window.addEventListener("blur", () => {
        this.keyState.left = false;
        this.keyState.right = false;
        this.keyState.jump = false;
        this.touchState.left = false;
        this.touchState.right = false;
        this.touchState.jump = false;
        this._syncTouchButtons();
      });

      this._bindTouchButton(ui.touchLeft, "left");
      this._bindTouchButton(ui.touchRight, "right");
      this._bindTouchButton(ui.touchJump, "jump");

      ui.btnPlay.addEventListener("click", () => {
        AudioFX.unlock();
        AudioFX.click();
        this.startLevel(this.selectedLevelIndex, true);
      });
      ui.btnMenuMute.addEventListener("click", () => this.toggleMute());
      ui.btnMute.addEventListener("click", () => this.toggleMute());
      ui.btnRestartHud.addEventListener("click", () => {
        AudioFX.click();
        this.startLevel(this.currentLevelIndex, false);
      });
      ui.btnPause.addEventListener("click", () => {
        AudioFX.click();
        this.pauseGame();
      });

      ui.btnResume.addEventListener("click", () => {
        AudioFX.click();
        this.resumeGame();
      });
      ui.btnPauseRestart.addEventListener("click", () => {
        AudioFX.click();
        this.startLevel(this.currentLevelIndex, false);
      });
      ui.btnPauseMenu.addEventListener("click", () => {
        AudioFX.click();
        this.goToMenu();
      });

      ui.btnNextLevel.addEventListener("click", () => {
        AudioFX.click();
        this.nextLevel();
      });
      ui.btnCompleteReplay.addEventListener("click", () => {
        AudioFX.click();
        this.startLevel(this.currentLevelIndex, false);
      });
      ui.btnCompleteMenu.addEventListener("click", () => {
        AudioFX.click();
        this.goToMenu();
      });

      ui.btnGameOverRetry.addEventListener("click", () => {
        AudioFX.click();
        this.startLevel(this.currentLevelIndex, false);
      });
      ui.btnGameOverMenu.addEventListener("click", () => {
        AudioFX.click();
        this.goToMenu();
      });

      ui.btnVictoryReplay.addEventListener("click", () => {
        AudioFX.click();
        this.startLevel(0, true);
      });
      ui.btnVictoryMenu.addEventListener("click", () => {
        AudioFX.click();
        this.goToMenu();
      });
    }

    _bindTouchButton(el, action) {
      if (!el) return;
      const press = (e) => {
        e.preventDefault();
        AudioFX.unlock();
        if (action === "jump" && !this.touchState.jump) {
          this.input.jumpPressed = true;
        }
        this.touchState[action] = true;
        el.classList.add("pressed");
      };
      const release = (e) => {
        e.preventDefault();
        if (action === "jump" && this.touchState.jump && !this.keyState.jump) {
          this.input.jumpReleased = true;
        }
        this.touchState[action] = false;
        el.classList.remove("pressed");
      };
      el.addEventListener("pointerdown", press);
      el.addEventListener("pointerup", release);
      el.addEventListener("pointercancel", release);
      el.addEventListener("pointerleave", release);
    }

    _syncTouchButtons() {
      ui.touchLeft.classList.toggle("pressed", this.touchState.left);
      ui.touchRight.classList.toggle("pressed", this.touchState.right);
      ui.touchJump.classList.toggle("pressed", this.touchState.jump);
    }

    _handleResize() {
      const rect = canvas.parentElement.getBoundingClientRect();
      this.cssW = Math.max(320, Math.floor(rect.width));
      this.cssH = Math.max(240, Math.floor(rect.height));
      this.dpr = Math.min(window.devicePixelRatio || 1, 2);

      canvas.width = Math.round(this.cssW * this.dpr);
      canvas.height = Math.round(this.cssH * this.dpr);
      canvas.style.width = `${this.cssW}px`;
      canvas.style.height = `${this.cssH}px`;

      const targetH = 600;
      const minW = 540;
      this.camScale = Math.min(this.cssH / targetH, this.cssW / minW);
      this.camScale = clamp(this.camScale, 0.55, 2.4);
      this.worldViewW = this.cssW / this.camScale;
      this.worldViewH = this.cssH / this.camScale;

      this._updateTouchVisibility();
    }

    _updateTouchVisibility() {
      const show =
        this.state === "playing" && (this.isTouchDevice || this.cssW <= 900);
      ui.touchControls.classList.toggle("hidden", !show);
    }

    toggleMute() {
      const muted = AudioFX.toggleMute();
      this._updateMuteUI();
      if (this.state === "playing") {
        this._showToast(muted ? "Звук выключен" : "Звук включён");
      }
    }

    _updateMuteUI() {
      const muted = AudioFX.isMuted();
      ui.iconSoundOn.classList.toggle("hidden", muted);
      ui.iconSoundOff.classList.toggle("hidden", !muted);
      ui.btnMenuMute.textContent = muted ? "Звук выкл" : "Звук вкл";
    }

    /* Переключение состояний и экранов */
    _showOverlay(name) {
      ui.overlayMenu.classList.toggle("hidden", name !== "menu");
      ui.overlayPause.classList.toggle("hidden", name !== "paused");
      ui.overlayComplete.classList.toggle("hidden", name !== "complete");
      ui.overlayGameOver.classList.toggle("hidden", name !== "gameover");
      ui.overlayVictory.classList.toggle("hidden", name !== "victory");
      ui.hud.classList.toggle("hidden", name === "menu");
      this._updateTouchVisibility();
    }

    _showToast(text) {
      ui.toastBanner.classList.remove("hidden");
      ui.toastBanner.style.animation = "none";
      void ui.toastBanner.offsetWidth;
      ui.toastBanner.style.animation = "";
      ui.toastBanner.textContent = text;
    }

    _renderMenuUI() {
      ui.menuBestScore.textContent = String(this.save.bestScore);
      let totalShards = 0;
      const maxShards = LEVELS.length * 3;
      LEVELS.forEach((lvl) => {
        totalShards += this.save.levels[lvl.id]?.bestGems || 0;
      });
      ui.menuTotalShards.textContent = `${totalShards}/${maxShards}`;

      ui.sectorGrid.innerHTML = "";
      LEVELS.forEach((lvl, idx) => {
        const st = this.save.levels[lvl.id] || {
          unlocked: idx === 0,
          cleared: false,
          bestCoins: 0,
          bestGems: 0,
        };
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = `sector-card theme-${lvl.theme}${idx === this.selectedLevelIndex ? " selected" : ""}`;
        btn.disabled = !st.unlocked;
        btn.setAttribute("role", "listitem");

        let shardsHtml = "";
        for (let g = 0; g < 3; g++) {
          shardsHtml += `<span class="mini-shard${g < st.bestGems ? " got" : ""}"></span>`;
        }

        const statusLabel = st.cleared
          ? "Пройден"
          : st.unlocked
            ? "Доступен"
            : "Закрыт";
        const statusClass = st.cleared ? "sector-status cleared" : "sector-status";

        btn.innerHTML = `
          <div class="sector-card-top">
            <span class="sector-num">${lvl.code || `SEC-0${lvl.number}`}</span>
            <span class="${statusClass}">${statusLabel}</span>
          </div>
          <div class="sector-title">${lvl.name}</div>
          <div class="sector-sub">${lvl.subtitle}</div>
          <div class="sector-stats-row">
            <span class="sector-cog-count">
              <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="8" cy="8" r="2.2"></circle>
                <path d="M8 2v1.6M8 12.4V14M2 8h1.6M12.4 8H14M3.76 3.76l1.13 1.13M11.11 11.11l1.13 1.13M12.24 3.76l-1.13 1.13M4.89 11.11l-1.13 1.13"></path>
              </svg>
              <span>${st.bestCoins}/${lvl.coins.length}</span>
            </span>
            <span class="mini-shards" aria-label="Осколки ${st.bestGems} из 3">${shardsHtml}</span>
          </div>
        `;

        btn.addEventListener("click", () => {
          if (!st.unlocked) return;
          AudioFX.unlock();
          AudioFX.click();
          this.selectedLevelIndex = idx;
          this._loadLevelData(idx, true);
          this._renderMenuUI();
        });

        ui.sectorGrid.appendChild(btn);
      });
    }

    startLevel(index, resetRunScore = false) {
      this.currentLevelIndex = clamp(index, 0, LEVELS.length - 1);
      this.selectedLevelIndex = this.currentLevelIndex;
      if (resetRunScore) {
        this.totalRunScore = 0;
      }
      this._loadLevelData(this.currentLevelIndex, false);
      this.state = "playing";
      this._showOverlay("playing");
      this._updateHUD();
      this._showToast(`${this.levelDef.code} · ${this.levelDef.name}`);
    }

    pauseGame() {
      if (this.state !== "playing") return;
      this.state = "paused";
      ui.pauseLevelInfo.textContent = `${this.levelDef.code} · ${this.levelDef.name}`;
      ui.pauseScore.textContent = String(this.totalRunScore + this.score);
      ui.pauseCogs.textContent = `${this.coinsCollected}/${this.coins.length}`;
      ui.pauseShards.textContent = `${this.gemsCollected}/${this.gems.length}`;
      this._showOverlay("paused");
    }

    resumeGame() {
      if (this.state !== "paused") return;
      this.state = "playing";
      this.lastFrame = performance.now();
      this._showOverlay("playing");
    }

    nextLevel() {
      if (this.currentLevelIndex + 1 < LEVELS.length) {
        this.startLevel(this.currentLevelIndex + 1, false);
      } else {
        this.goToMenu();
      }
    }

    goToMenu() {
      this.state = "menu";
      this._loadLevelData(this.selectedLevelIndex, true);
      this._renderMenuUI();
      this._showOverlay("menu");
    }

    _completeLevel() {
      const levelBonus = 500 + this.player.hearts * 150;
      this.score += levelBonus;
      const runTotal = this.totalRunScore + this.score;
      this.totalRunScore = runTotal;

      const isNewRecord = runTotal > this.save.bestScore;
      if (isNewRecord) {
        this.save.bestScore = runTotal;
      }

      const prev = this.save.levels[this.levelDef.id] || {
        unlocked: true,
        cleared: false,
        bestCoins: 0,
        bestGems: 0,
        bestTime: null,
      };
      this.save.levels[this.levelDef.id] = {
        unlocked: true,
        cleared: true,
        bestCoins: Math.max(prev.bestCoins, this.coinsCollected),
        bestGems: Math.max(prev.bestGems, this.gemsCollected),
        bestTime:
          prev.bestTime == null
            ? Math.round(this.levelTime)
            : Math.min(prev.bestTime, Math.round(this.levelTime)),
      };

      const nextLvl = LEVELS[this.currentLevelIndex + 1];
      if (nextLvl) {
        if (!this.save.levels[nextLvl.id]) {
          this.save.levels[nextLvl.id] = {
            unlocked: true,
            cleared: false,
            bestCoins: 0,
            bestGems: 0,
            bestTime: null,
          };
        } else {
          this.save.levels[nextLvl.id].unlocked = true;
        }
      }
      writeSave(this.save);

      this._spawnBurst(this.goal.x, this.goal.y - 50, "#38e4d8", 34, 270);
      this._spawnBurst(this.goal.x, this.goal.y - 50, "#f2c374", 24, 210);

      if (!nextLvl) {
        AudioFX.victory();
        this.state = "victory";
        let totalShards = 0;
        LEVELS.forEach((l) => {
          totalShards += this.save.levels[l.id]?.bestGems || 0;
        });
        ui.victoryScore.textContent = String(runTotal);
        ui.victoryBest.textContent = String(this.save.bestScore);
        ui.victoryShards.textContent = `${totalShards}/${LEVELS.length * 3}`;
        ui.victoryNewRecord.classList.toggle("hidden", !isNewRecord);
        this._showOverlay("victory");
      } else {
        AudioFX.levelClear();
        this.state = "complete";
        ui.completeTitle.textContent = this.levelDef.name;
        ui.completeSubtitle.textContent = `Бонус портала +${levelBonus}`;
        ui.completeScore.textContent = String(runTotal);
        ui.completeCogs.textContent = `${this.coinsCollected}/${this.coins.length}`;
        ui.completeTime.textContent = formatTime(this.levelTime);
        ui.completeNewRecord.classList.toggle("hidden", !isNewRecord);

        ui.completeShardStars.innerHTML = "";
        for (let g = 0; g < this.gems.length; g++) {
          const el = document.createElement("span");
          el.className = `big-shard${g < this.gemsCollected ? " got" : ""}`;
          el.style.animationDelay = `${g * 0.12}s`;
          ui.completeShardStars.appendChild(el);
        }
        this._showOverlay("complete");
      }
    }

    _triggerGameOver() {
      const runTotal = this.totalRunScore + this.score;
      if (runTotal > this.save.bestScore) {
        this.save.bestScore = runTotal;
        writeSave(this.save);
      }
      this.state = "gameover";
      ui.gameoverScore.textContent = String(runTotal);
      ui.gameoverBest.textContent = String(this.save.bestScore);
      ui.gameoverCogs.textContent = `${this.coinsCollected}/${this.coins.length}`;
      ui.gameoverDesc.textContent = `${this.levelDef.code} · ${this.levelDef.name}`;
      this._showOverlay("gameover");
    }

    /* Загрузка уровня */
    _loadLevelData(index, isPreview) {
      const def = LEVELS[clamp(index, 0, LEVELS.length - 1)];
      this.levelDef = def;
      this.biome = BIOMES[def.theme] || BIOMES.terraces;

      this.score = 0;
      this.levelTime = 0;
      this.coinCombo = 0;
      this.coinComboTimer = 0;
      this.coinsCollected = 0;
      this.gemsCollected = 0;
      this.respawnFade = 0;
      this.shakeTime = 0;
      this.hitstopTimer = 0;

      this.platforms = def.platforms.map((p) => ({
        ...p,
        baseX: p.x,
        baseY: p.y,
        prevX: p.x,
        prevY: p.y,
        vx: 0,
        vy: 0,
        state: "idle", // crumble: idle | shaking | gone | respawning
        timer: 0,
        respawnTime: p.respawnTime || 2.5,
      }));

      this.springs = (def.springs || []).map((s) => ({
        x: s.x,
        y: s.y,
        w: 40,
        h: 20,
        power: s.power || PHYSICS.SPRING_DEFAULT,
        compress: 0,
      }));

      this.spikes = (def.spikes || []).map((sp) => ({
        x: sp.x,
        y: sp.y,
        count: sp.count || 1,
        unitW: 28,
        w: (sp.count || 1) * 28,
        h: 22,
      }));

      this.checkpoints = (def.checkpoints || []).map((cp) => ({
        x: cp.x,
        y: cp.y,
        active: false,
        pulse: 0,
        pop: 0,
      }));

      this.coins = (def.coins || []).map((c, i) => ({
        x: c.x,
        y: c.y,
        collected: false,
        phase: i * 0.5,
      }));

      this.gems = (def.gems || []).map((g, i) => ({
        x: g.x,
        y: g.y,
        collected: false,
        phase: i * 1.15,
      }));

      this.enemies = (def.enemies || []).map((e, i) => {
        if (e.type === "drone") {
          return {
            type: "drone",
            x: e.x,
            y: e.y,
            baseY: e.y,
            w: 38,
            h: 26,
            minX: e.minX,
            maxX: e.maxX,
            speed: e.speed || 92,
            bobAmp: e.bobAmp || 20,
            dir: i % 2 === 0 ? 1 : -1,
            phase: i * 0.9,
            alive: true,
          };
        }
        if (e.type === "ram") {
          return {
            type: "ram",
            x: e.x,
            y: e.y - 40,
            w: 46,
            h: 40,
            minX: e.minX,
            maxX: e.maxX,
            speed: e.speed || 80,
            chargeSpeed: e.chargeSpeed || 305,
            dir: -1,
            hp: 2,
            aiState: "patrol", // patrol | telegraph | charge | cooldown | stunned
            aiTimer: 0,
            phase: i * 0.6,
            steamTimer: 0,
            alive: true,
          };
        }
        // beetle
        return {
          type: "beetle",
          x: e.x,
          y: e.y - 28,
          w: 36,
          h: 28,
          minX: e.minX,
          maxX: e.maxX,
          speed: e.speed || 68,
          dir: i % 2 === 0 ? 1 : -1,
          phase: i * 0.7,
          alive: true,
        };
      });

      this.decorations = (def.decorations || []).map((d) => ({ ...d }));
      this.goal = { x: def.goal.x, y: def.goal.y };
      this.spawnPoint = { x: def.spawn.x, y: def.spawn.y };
      this.player = this._createPlayer(def.spawn.x, def.spawn.y);

      this.particles = [];
      this.floatingTexts = [];
      this._initEnvironment(def.id + 307);

      if (isPreview) {
        this.camX = 0;
        this.camY = clamp(def.spawn.y - this.worldViewH * 0.6, 0, Math.max(0, def.worldHeight - this.worldViewH));
      } else {
        this._snapCamera();
      }
      this._updateHUD();
    }

    _initEnvironment(seed) {
      const rand = createSeededRandom(seed);
      this.clouds = [];
      for (let i = 0; i < 10; i++) {
        this.clouds.push({
          x: rand() * 1900,
          y: 45 + rand() * 190,
          w: 90 + rand() * 120,
          h: 18 + rand() * 16,
          speed: 7 + rand() * 12,
        });
      }

      // Фоновые шестерни (в Башне Часовщика их больше)
      this.bgGears = [];
      const gearCount = this.levelDef.theme === "clocktower" ? 9 : 5;
      for (let i = 0; i < gearCount; i++) {
        this.bgGears.push({
          x: rand() * 1500,
          y: 90 + rand() * 420,
          r: 55 + rand() * 95,
          teeth: 10 + Math.floor(rand() * 8) * 2,
          speed: (0.06 + rand() * 0.12) * (i % 2 === 0 ? 1 : -1),
          angle: rand() * Math.PI * 2,
          alpha: this.levelDef.theme === "clocktower" ? 0.24 : 0.11,
        });
      }

      this.ambientParticles = [];
      for (let i = 0; i < 34; i++) {
        this.ambientParticles.push({
          x: rand() * 1440,
          y: rand() * 780,
          size: 2 + rand() * 2.8,
          vx: -12 - rand() * 20,
          vy: this.biome.ambientType === "spark" ? -18 - rand() * 26 : 6 + rand() * 16,
          phase: rand() * Math.PI * 2,
          alpha: 0.28 + rand() * 0.5,
        });
      }

      this.rainStreaks = [];
      for (let i = 0; i < 72; i++) {
        this.rainStreaks.push({
          x: rand() * 1500,
          y: rand() * 820,
          len: 16 + rand() * 20,
          speed: 520 + rand() * 240,
          alpha: 0.16 + rand() * 0.22,
        });
      }
    }

    _snapCamera() {
      const maxX = Math.max(0, this.levelDef.worldWidth - this.worldViewW);
      const maxY = Math.max(0, this.levelDef.worldHeight - this.worldViewH);
      this.camX = clamp(this.player.x - this.worldViewW * 0.35, 0, maxX);
      this.camY = clamp(this.player.y - this.worldViewH * 0.56, 0, maxY);
    }

    /* Обновление HUD */
    _updateHUD() {
      let heartsHtml = "";
      for (let i = 0; i < PHYSICS.MAX_HEARTS; i++) {
        const filled = i < this.player.hearts;
        heartsHtml += `<span class="heart-cell${filled ? " full" : " empty"}" aria-hidden="true"></span>`;
      }
      ui.hudHearts.innerHTML = heartsHtml;
      ui.hudCogs.textContent = `${this.coinsCollected}/${this.coins.length}`;
      ui.hudShards.textContent = `${this.gemsCollected}/${this.gems.length}`;
      ui.hudSectorCode.textContent = this.levelDef.code || `SEC-0${this.levelDef.number}`;
      ui.hudLevelName.textContent = this.levelDef.name;
      ui.hudScore.textContent = String(this.totalRunScore + this.score);
    }

    /* Частицы и всплывающие подписи */
    _spawnBurst(x, y, color, count = 10, speed = 150, gravity = 460) {
      for (let i = 0; i < count; i++) {
        const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.45;
        const spd = speed * (0.45 + Math.random() * 0.7);
        this.particles.push({
          x,
          y,
          vx: Math.cos(angle) * spd,
          vy: Math.sin(angle) * spd - 45,
          size: 2.5 + Math.random() * 4,
          color,
          life: 0.32 + Math.random() * 0.34,
          maxLife: 0.66,
          gravity,
          square: true,
        });
      }
    }

    _spawnSteam(x, y, count = 4, color = "rgba(244, 232, 214, 0.72)") {
      for (let i = 0; i < count; i++) {
        this.particles.push({
          x: x + (Math.random() - 0.5) * 14,
          y: y + (Math.random() - 0.5) * 6,
          vx: (Math.random() - 0.5) * 52,
          vy: -24 - Math.random() * 50,
          size: 3 + Math.random() * 4.5,
          color,
          life: 0.3 + Math.random() * 0.25,
          maxLife: 0.55,
          gravity: -40,
          square: false,
        });
      }
    }

    _spawnText(x, y, text, color = "#f2c374", scale = 1) {
      this.floatingTexts.push({
        x,
        y,
        text,
        color,
        scale,
        vy: -56,
        life: 0.92,
        maxLife: 0.92,
      });
    }

    _addShake(amp, duration = 0.14) {
      this.shakeAmp = Math.max(this.shakeAmp, amp);
      this.shakeTime = Math.max(this.shakeTime, duration);
    }

    /* Игровой цикл */
    _loop(ts) {
      const rawDt = (ts - this.lastFrame) / 1000;
      this.lastFrame = ts;
      const frameDt = clamp(rawDt, 0, PHYSICS.MAX_FRAME_DT);

      this.time += frameDt;
      this._updateAmbient(frameDt);

      if (this.state === "menu") {
        // В меню крутим ключ и пускаем пар у персонажа на стартовой площадке
        this.player.keyAngle += frameDt * 3.4;
        this.player.steamTimer += frameDt;
        if (this.player.steamTimer > 0.42) {
          this.player.steamTimer = 0;
          this._spawnSteam(this.player.x + 6, this.player.y + 18, 1, "rgba(255, 232, 200, 0.48)");
        }
        this._updateParticles(frameDt);

        const maxX = Math.max(0, this.levelDef.worldWidth - this.worldViewW);
        const maxY = Math.max(0, this.levelDef.worldHeight - this.worldViewH);
        this.camX = clamp(Math.sin(this.time * 0.18) * 110 + 110, 0, maxX);
        this.camY = clamp(this.levelDef.spawn.y - this.worldViewH * 0.66, 0, maxY);
      } else if (this.state === "playing") {
        this.accumulator += frameDt;
        while (this.accumulator >= PHYSICS.FIXED_DT) {
          if (this.hitstopTimer > 0) {
            this.hitstopTimer = Math.max(0, this.hitstopTimer - PHYSICS.FIXED_DT);
          } else {
            this._fixedUpdate(PHYSICS.FIXED_DT);
          }
          this.accumulator -= PHYSICS.FIXED_DT;
        }
      }

      this._render();
      requestAnimationFrame((nextTs) => this._loop(nextTs));
    }

    _updateAmbient(dt) {
      for (const c of this.clouds) {
        c.x += c.speed * dt;
        if (c.x > 2100) c.x = -240;
      }
      for (const g of this.bgGears) {
        g.angle += g.speed * dt;
      }
      for (const a of this.ambientParticles) {
        a.phase += dt * 1.9;
        a.x += (a.vx + Math.sin(a.phase) * 14) * dt;
        a.y += a.vy * dt;
        if (a.x < -30) a.x = 1470;
        if (a.y < -30) a.y = 790;
        if (a.y > 800) a.y = -20;
      }
      if (this.biome.ambientType === "rain") {
        for (const r of this.rainStreaks) {
          r.x -= r.speed * 0.28 * dt;
          r.y += r.speed * dt;
          if (r.y > 840 || r.x < -40) {
            r.y = -30;
            r.x = Math.random() * 1650;
          }
        }
      }
    }

    /* Шаг физики */
    _fixedUpdate(dt) {
      this.levelTime += dt;

      if (this.shakeTime > 0) {
        this.shakeTime = Math.max(0, this.shakeTime - dt);
        if (this.shakeTime === 0) this.shakeAmp = 0;
      }
      if (this.respawnFade > 0) {
        this.respawnFade = Math.max(0, this.respawnFade - dt * 2.4);
      }
      if (this.coinComboTimer > 0) {
        this.coinComboTimer -= dt;
        if (this.coinComboTimer <= 0) this.coinCombo = 0;
      }

      this._updatePlatforms(dt);

      const p = this.player;
      if (p.onGround && p.groundPlatform && p.groundPlatform.type === "moving") {
        p.x += p.groundPlatform.x - p.groundPlatform.prevX;
        p.y += p.groundPlatform.y - p.groundPlatform.prevY;
      }

      this._updatePlayer(dt);
      this._updateSprings(dt);
      this._updateCheckpoints(dt);
      this._updateCollectibles(dt);
      this._updateSpikes();
      this._updateEnemies(dt);
      this._checkGoal();
      this._updateParticles(dt);
      this._updateCamera(dt);

      this.input.jumpPressed = false;
      this.input.jumpReleased = false;
    }

    _updatePlatforms(dt) {
      for (const plat of this.platforms) {
        plat.prevX = plat.x;
        plat.prevY = plat.y;

        if (plat.type === "moving") {
          const omega = plat.speed || 1.4;
          const wave = (Math.sin(this.levelTime * omega + (plat.phase || 0)) + 1) * 0.5;
          plat.x = plat.baseX + (plat.dx || 0) * wave;
          plat.y = plat.baseY + (plat.dy || 0) * wave;
          plat.vx = (plat.x - plat.prevX) / dt;
          plat.vy = (plat.y - plat.prevY) / dt;
        } else if (plat.type === "crumble") {
          if (plat.state === "shaking") {
            plat.timer -= dt;
            if (Math.random() < 0.4) {
              this._spawnBurst(
                plat.x + Math.random() * plat.w,
                plat.y + plat.h,
                this.biome.crumbleGlass,
                1,
                50,
                380
              );
            }
            if (plat.timer <= 0) {
              plat.state = "gone";
              plat.timer = plat.respawnTime || 2.5;
              AudioFX.crumble();
              this._spawnBurst(
                plat.x + plat.w * 0.5,
                plat.y + plat.h * 0.5,
                this.biome.crumbleGlass,
                14,
                150
              );
              this._spawnBurst(
                plat.x + plat.w * 0.5,
                plat.y + plat.h * 0.5,
                this.biome.crumbleFrame,
                6,
                110
              );
            }
          } else if (plat.state === "gone") {
            plat.timer -= dt;
            if (plat.timer <= 0) {
              plat.state = "respawning";
              plat.timer = 0.28;
              this._spawnSteam(plat.x + plat.w * 0.5, plat.y + plat.h * 0.5, 6, "rgba(56, 228, 216, 0.55)");
            }
          } else if (plat.state === "respawning") {
            plat.timer -= dt;
            if (plat.timer <= 0) {
              plat.state = "idle";
            }
          }
        }
      }
    }

    _updatePlayer(dt) {
      const p = this.player;
      const moveLeft = this.keyState.left || this.touchState.left;
      const moveRight = this.keyState.right || this.touchState.right;
      const jumpHeld = this.keyState.jump || this.touchState.jump;
      const dir = (moveRight ? 1 : 0) - (moveLeft ? 1 : 0);

      if (p.invulnTimer > 0) p.invulnTimer = Math.max(0, p.invulnTimer - dt);

      if (dir !== 0) {
        p.facing = dir;
        const accel = p.onGround ? PHYSICS.GROUND_ACCEL : PHYSICS.AIR_ACCEL;
        p.vx += dir * accel * dt;
        p.vx = clamp(p.vx, -PHYSICS.MOVE_SPEED, PHYSICS.MOVE_SPEED);
      } else {
        const decel = p.onGround ? PHYSICS.GROUND_DECEL : PHYSICS.AIR_DRAG;
        if (Math.abs(p.vx) <= decel * dt) {
          p.vx = 0;
        } else {
          p.vx -= Math.sign(p.vx) * decel * dt;
        }
      }

      if (p.onGround) {
        p.coyoteTimer = PHYSICS.COYOTE_TIME;
        p.doubleJumpReady = true;
      } else {
        p.coyoteTimer = Math.max(0, p.coyoteTimer - dt);
      }

      if (this.input.jumpPressed) {
        p.jumpBufferTimer = PHYSICS.JUMP_BUFFER;
      } else {
        p.jumpBufferTimer = Math.max(0, p.jumpBufferTimer - dt);
      }

      if (p.jumpBufferTimer > 0) {
        if (p.coyoteTimer > 0) {
          p.vy = PHYSICS.JUMP_VEL;
          p.onGround = false;
          p.groundPlatform = null;
          p.coyoteTimer = 0;
          p.jumpBufferTimer = 0;
          p.scaleX = 0.8;
          p.scaleY = 1.24;
          AudioFX.jump();
          this._spawnSteam(p.x + p.w * 0.5, p.y + p.h, 5);
        } else if (p.doubleJumpReady) {
          p.vy = PHYSICS.DOUBLE_JUMP_VEL;
          p.doubleJumpReady = false;
          p.jumpBufferTimer = 0;
          p.scaleX = 0.76;
          p.scaleY = 1.28;
          AudioFX.doubleJump();
          this._spawnBurst(p.x + p.w * 0.5, p.y + p.h - 2, "#38e4d8", 9, 130, 120);
          this._spawnSteam(p.x + p.w * 0.5, p.y + p.h, 4, "rgba(255, 224, 150, 0.7)");
        }
      }

      if (this.input.jumpReleased && p.vy < PHYSICS.JUMP_CUT_VY) {
        p.vy *= PHYSICS.JUMP_CUT_MULT;
      }

      let grav = PHYSICS.GRAVITY;
      if (!p.onGround && Math.abs(p.vy) < PHYSICS.APEX_VY && jumpHeld) {
        grav *= PHYSICS.APEX_MULT;
      } else if (p.vy > 0) {
        grav *= PHYSICS.FALL_MULT;
      }
      p.vy = Math.min(p.vy + grav * dt, PHYSICS.MAX_FALL);

      // Коллизии по X
      p.x += p.vx * dt;
      if (p.x < 0) {
        p.x = 0;
        p.vx = 0;
      }
      if (p.x + p.w > this.levelDef.worldWidth) {
        p.x = this.levelDef.worldWidth - p.w;
        p.vx = 0;
      }

      for (const plat of this.platforms) {
        if (plat.type === "oneway") continue;
        if (plat.type === "crumble" && plat.state === "gone") continue;
        if (rectsOverlap(p.x, p.y, p.w, p.h, plat.x, plat.y, plat.w, plat.h)) {
          if (p.vx > 0) {
            p.x = plat.x - p.w;
            p.vx = 0;
          } else if (p.vx < 0) {
            p.x = plat.x + plat.w;
            p.vx = 0;
          }
        }
      }

      // Коллизии по Y
      const wasOnGround = p.onGround;
      const prevVy = p.vy;
      const prevBottom = p.y + p.h;
      p.y += p.vy * dt;
      p.onGround = false;
      p.groundPlatform = null;

      for (const plat of this.platforms) {
        if (plat.type === "crumble" && plat.state === "gone") continue;
        if (!rectsOverlap(p.x, p.y, p.w, p.h, plat.x, plat.y, plat.w, plat.h)) {
          continue;
        }
        if (plat.type === "oneway") {
          if (p.vy >= 0 && prevBottom <= plat.y + 10) {
            p.y = plat.y - p.h;
            p.vy = 0;
            p.onGround = true;
            p.groundPlatform = plat;
          }
        } else if (p.vy >= 0 && prevBottom <= plat.y + 14) {
          p.y = plat.y - p.h;
          p.vy = 0;
          p.onGround = true;
          p.groundPlatform = plat;
        } else if (p.vy < 0 && p.y >= plat.y + plat.h - 16) {
          p.y = plat.y + plat.h;
          p.vy = 0;
        }
      }

      if (p.onGround && p.groundPlatform && p.groundPlatform.type === "crumble") {
        if (p.groundPlatform.state === "idle") {
          p.groundPlatform.state = "shaking";
          p.groundPlatform.timer = PHYSICS.CRUMBLE_FUSE;
        }
      }

      if (p.onGround && !wasOnGround && prevVy > 140) {
        p.scaleX = clamp(1 + prevVy * 0.00048, 1.1, 1.3);
        p.scaleY = clamp(1 - prevVy * 0.00042, 0.74, 0.88);
        AudioFX.land();
        this._spawnSteam(p.x + p.w * 0.5, p.y + p.h, 4);
      }

      p.scaleX = lerp(p.scaleX, 1, Math.min(1, dt * 13));
      p.scaleY = lerp(p.scaleY, 1, Math.min(1, dt * 13));

      // Скорость вращения ключа-антенны зависит от движения
      const speedFactor = 1 + Math.abs(p.vx) / 110 + (p.onGround ? 0 : 1.4);
      p.keyAngle += dt * 4.2 * speedFactor;

      // Цикл бега и частицы пара/искр
      if (p.onGround && Math.abs(p.vx) > 25) {
        p.runCycle += dt * (Math.abs(p.vx) / 26);
      } else {
        p.runCycle = 0;
      }

      p.steamTimer += dt;
      const trailInterval = Math.abs(p.vx) > 40 || !p.onGround ? 0.09 : 0.42;
      if (p.steamTimer >= trailInterval) {
        p.steamTimer = 0;
        const backX = p.x + p.w * 0.5 - p.facing * 10;
        const backY = p.y + 18;
        this._spawnSteam(backX, backY, 1, "rgba(235, 224, 210, 0.52)");
        if (!p.onGround && p.vy < 0 && Math.random() < 0.6) {
          this.particles.push({
            x: backX,
            y: p.y + p.h - 4,
            vx: -p.facing * (35 + Math.random() * 40),
            vy: 30 + Math.random() * 45,
            size: 2.5,
            color: Math.random() < 0.5 ? "#38e4d8" : "#f2c374",
            life: 0.24,
            maxLife: 0.24,
            gravity: 260,
            square: true,
          });
        }
      }

      if (p.y > this.levelDef.worldHeight + 60) {
        this._damagePlayer(true);
      }
    }

    _damagePlayer(fromPit = false, knockX = 0) {
      const p = this.player;
      if (!fromPit && p.invulnTimer > 0) return;

      p.hearts -= 1;
      AudioFX.hurt();
      this._addShake(9, 0.24);
      this._updateHUD();

      if (p.hearts <= 0) {
        this._spawnBurst(p.x + p.w * 0.5, p.y + p.h * 0.5, "#f05d4e", 18, 220);
        this._spawnBurst(p.x + p.w * 0.5, p.y + p.h * 0.5, "#f2c374", 12, 170);
        this._triggerGameOver();
        return;
      }

      if (fromPit) {
        this.respawnFade = 1;
        p.x = this.spawnPoint.x;
        p.y = this.spawnPoint.y;
        p.vx = 0;
        p.vy = 0;
        p.doubleJumpReady = true;
        p.invulnTimer = PHYSICS.HURT_INVULN;
        this._snapCamera();
        this._spawnBurst(p.x + p.w * 0.5, p.y + p.h * 0.5, "#38e4d8", 16, 150);
        this._spawnText(p.x + p.w * 0.5, p.y - 14, "Перезапуск", "#4fc3d9", 0.92);
        for (const plat of this.platforms) {
          if (plat.type === "crumble") {
            plat.state = "idle";
            plat.timer = 0;
          }
        }
      } else {
        p.invulnTimer = PHYSICS.HURT_INVULN;
        p.vx = knockX !== 0 ? knockX : -p.facing * 210;
        p.vy = -370;
        p.onGround = false;
        p.scaleX = 0.78;
        p.scaleY = 1.24;
        this._spawnBurst(p.x + p.w * 0.5, p.y + p.h * 0.5, "#f05d4e", 12, 160);
      }
    }

    _updateSprings(dt) {
      const p = this.player;
      for (const s of this.springs) {
        if (s.compress > 0) s.compress = Math.max(0, s.compress - dt * 5);

        const sx = s.x - s.w * 0.5;
        const sy = s.y - s.h;
        if (
          p.vy >= 0 &&
          rectsOverlap(p.x, p.y, p.w, p.h, sx, sy - 4, s.w, s.h + 4) &&
          p.y + p.h <= s.y + 8
        ) {
          p.y = sy - p.h;
          p.vy = -s.power;
          p.onGround = false;
          p.groundPlatform = null;
          p.doubleJumpReady = true;
          p.scaleX = 0.74;
          p.scaleY = 1.34;
          s.compress = 1;
          AudioFX.spring();
          this._addShake(3.8, 0.1);
          this._spawnSteam(s.x, sy, 8, "rgba(255, 245, 228, 0.85)");
          this._spawnBurst(s.x, sy, "#f2c374", 8, 150, 140);
        }
      }
    }

    _updateCheckpoints(dt) {
      const p = this.player;
      for (const cp of this.checkpoints) {
        cp.pulse += dt * 5;
        if (cp.pop > 0) cp.pop = Math.max(0, cp.pop - dt * 3);
        if (!cp.active && Math.abs(p.x + p.w * 0.5 - cp.x) < 36 && Math.abs(p.y + p.h - cp.y) < 66) {
          cp.active = true;
          cp.pop = 1;
          this.spawnPoint = { x: cp.x - p.w * 0.5, y: cp.y - p.h - 4 };
          this.score += 150;
          AudioFX.checkpoint();
          this._spawnBurst(cp.x, cp.y - 52, "#38e4d8", 18, 175, 160);
          this._spawnText(cp.x, cp.y - 76, "Фонарь зажжён", "#4fc3d9", 0.96);
          this._updateHUD();
        }
      }
    }

    _updateCollectibles(dt) {
      const p = this.player;
      const pcx = p.x + p.w * 0.5;
      const pcy = p.y + p.h * 0.5;

      for (const c of this.coins) {
        if (c.collected) continue;
        c.phase += dt * 3.4;
        const dx = pcx - c.x;
        const dy = pcy - c.y;
        if (dx * dx + dy * dy < 27 * 27) {
          c.collected = true;
          this.coinsCollected += 1;
          const bonus = 100 + Math.min(this.coinCombo, 8) * 15;
          this.score += bonus;
          AudioFX.coin(this.coinCombo);
          this.coinCombo += 1;
          this.coinComboTimer = 1.6;
          this._spawnBurst(c.x, c.y, "#f2c374", 8, 125, 160);
          this._spawnText(c.x, c.y - 12, `+${bonus}`, "#f7d388", 0.85);
          this._updateHUD();
        }
      }

      for (const g of this.gems) {
        if (g.collected) continue;
        g.phase += dt * 3.0;
        const dx = pcx - g.x;
        const dy = pcy - g.y;
        if (dx * dx + dy * dy < 32 * 32) {
          g.collected = true;
          this.gemsCollected += 1;
          this.score += 500;
          AudioFX.gem();
          this._addShake(3.5, 0.12);
          this._spawnBurst(g.x, g.y, "#38e4d8", 18, 200, 110);
          this._spawnBurst(g.x, g.y, "#f2c374", 10, 140, 100);
          this._spawnText(g.x, g.y - 18, "+500 осколок", "#4fc3d9", 1.0);
          this._updateHUD();
        }
      }
    }

    _updateSpikes() {
      const p = this.player;
      for (const sp of this.spikes) {
        if (rectsOverlap(p.x + 3, p.y + 4, p.w - 6, p.h - 4, sp.x + 4, sp.y - sp.h + 7, sp.w - 8, sp.h - 7)) {
          const knock = (p.x + p.w * 0.5 < sp.x + sp.w * 0.5 ? -1 : 1) * 200;
          this._damagePlayer(false, knock);
        }
      }
    }

    _updateEnemies(dt) {
      const p = this.player;
      const pcx = p.x + p.w * 0.5;
      const pcy = p.y + p.h * 0.5;
      const jumpHeld = this.keyState.jump || this.touchState.jump;

      for (const e of this.enemies) {
        if (!e.alive) continue;
        e.phase += dt * 5;

        if (e.type === "beetle") {
          e.x += e.dir * e.speed * dt;
          if (e.x <= e.minX) {
            e.x = e.minX;
            e.dir = 1;
          } else if (e.x + e.w >= e.maxX) {
            e.x = e.maxX - e.w;
            e.dir = -1;
          }
        } else if (e.type === "drone") {
          e.x += e.dir * e.speed * dt;
          if (e.x <= e.minX) {
            e.x = e.minX;
            e.dir = 1;
          } else if (e.x + e.w >= e.maxX) {
            e.x = e.maxX - e.w;
            e.dir = -1;
          }
          e.y = e.baseY + Math.sin(e.phase * 0.85) * e.bobAmp;
        } else if (e.type === "ram") {
          const ecx = e.x + e.w * 0.5;
          const ecy = e.y + e.h * 0.5;
          const dx = pcx - ecx;
          const dy = Math.abs(pcy - ecy);

          e.steamTimer += dt;
          const puffRate = e.aiState === "charge" ? 0.08 : e.aiState === "telegraph" ? 0.1 : 0.34;
          if (e.steamTimer >= puffRate) {
            e.steamTimer = 0;
            this._spawnSteam(
              ecx - e.dir * 8,
              e.y - 8,
              1,
              e.aiState === "telegraph" || e.aiState === "charge"
                ? "rgba(255, 180, 120, 0.7)"
                : "rgba(235, 224, 210, 0.52)"
            );
          }

          if (e.aiState === "stunned") {
            e.aiTimer -= dt;
            if (e.aiTimer <= 0) e.aiState = "patrol";
          } else if (e.aiState === "patrol") {
            e.x += e.dir * e.speed * dt;
            if (e.x <= e.minX) {
              e.x = e.minX;
              e.dir = 1;
            } else if (e.x + e.w >= e.maxX) {
              e.x = e.maxX - e.w;
              e.dir = -1;
            }
            if (dy < 54 && Math.abs(dx) < 330) {
              e.dir = dx >= 0 ? 1 : -1;
              e.aiState = "telegraph";
              e.aiTimer = 0.42;
              AudioFX.dashAlert();
              this._spawnSteam(ecx, e.y - 10, 4, "rgba(255, 175, 120, 0.78)");
            }
          } else if (e.aiState === "telegraph") {
            e.aiTimer -= dt;
            if (e.aiTimer <= 0) {
              e.aiState = "charge";
              e.aiTimer = 0.85;
            }
          } else if (e.aiState === "charge") {
            e.x += e.dir * e.chargeSpeed * dt;
            e.aiTimer -= dt;
            if (Math.random() < 0.45) {
              this._spawnBurst(ecx - e.dir * 18, e.y + e.h - 2, "#f2c374", 1, 70, 260);
            }
            if (e.x <= e.minX) {
              e.x = e.minX;
              e.aiState = "cooldown";
              e.aiTimer = 0.65;
              this._addShake(2.6, 0.08);
            } else if (e.x + e.w >= e.maxX) {
              e.x = e.maxX - e.w;
              e.aiState = "cooldown";
              e.aiTimer = 0.65;
              this._addShake(2.6, 0.08);
            } else if (e.aiTimer <= 0) {
              e.aiState = "cooldown";
              e.aiTimer = 0.65;
            }
          } else if (e.aiState === "cooldown") {
            e.aiTimer -= dt;
            if (e.aiTimer <= 0) {
              e.dir = -e.dir;
              e.aiState = "patrol";
            }
          }
        }

        if (rectsOverlap(p.x + 2, p.y + 2, p.w - 4, p.h - 2, e.x + 3, e.y + 3, e.w - 6, e.h - 5)) {
          const isStomp = p.vy > 0 && p.y + p.h - p.vy * dt <= e.y + e.h * 0.56;

          if (isStomp) {
            p.y = e.y - p.h;
            p.vy = jumpHeld ? PHYSICS.STOMP_HOLD_VEL : PHYSICS.STOMP_VEL;
            p.doubleJumpReady = true;
            p.scaleX = 1.24;
            p.scaleY = 0.78;
            this.hitstopTimer = 0.036;
            this._addShake(4.2, 0.12);

            if (e.type === "ram" && e.hp > 1) {
              e.hp -= 1;
              e.aiState = "stunned";
              e.aiTimer = 0.8;
              this.score += 150;
              AudioFX.chargerHit();
              this._spawnBurst(e.x + e.w * 0.5, e.y + 8, "#f2c374", 14, 185);
              this._spawnSteam(e.x + e.w * 0.5, e.y, 6);
              this._spawnText(e.x + e.w * 0.5, e.y - 16, "Броня сорвана", "#d8aa68", 0.88);
            } else {
              e.alive = false;
              const pts = e.type === "ram" ? 350 : e.type === "drone" ? 250 : 200;
              this.score += pts;
              AudioFX.stomp();
              const burstColor =
                e.type === "ram" ? "#f05d4e" : e.type === "drone" ? "#38e4d8" : this.biome.beetleShell;
              this._spawnBurst(e.x + e.w * 0.5, e.y + e.h * 0.5, burstColor, 14, 190);
              this._spawnBurst(e.x + e.w * 0.5, e.y + e.h * 0.5, "#f2c374", 6, 130);
              this._spawnText(e.x + e.w * 0.5, e.y - 12, `+${pts}`, "#f7d388", 0.95);
            }
            this._updateHUD();
          } else if (e.type !== "ram" || e.aiState !== "stunned") {
            const knock = (pcx < e.x + e.w * 0.5 ? -1 : 1) * 230;
            this._damagePlayer(false, knock);
          }
        }
      }
    }

    _checkGoal() {
      const p = this.player;
      const dx = p.x + p.w * 0.5 - this.goal.x;
      const dy = p.y + p.h * 0.5 - (this.goal.y - 48);
      if (dx * dx + dy * dy < 44 * 44) {
        this._completeLevel();
      }
    }

    _updateParticles(dt) {
      for (let i = this.particles.length - 1; i >= 0; i--) {
        const pt = this.particles[i];
        pt.life -= dt;
        if (pt.life <= 0) {
          this.particles.splice(i, 1);
          continue;
        }
        pt.vy += pt.gravity * dt;
        pt.x += pt.vx * dt;
        pt.y += pt.vy * dt;
      }

      for (let i = this.floatingTexts.length - 1; i >= 0; i--) {
        const ft = this.floatingTexts[i];
        ft.life -= dt;
        if (ft.life <= 0) {
          this.floatingTexts.splice(i, 1);
          continue;
        }
        ft.y += ft.vy * dt;
        ft.vy *= 0.94;
      }
    }

    _updateCamera(dt) {
      const p = this.player;
      const lookahead = p.facing * 85 + p.vx * 0.16;
      const targetX = p.x + p.w * 0.5 + lookahead - this.worldViewW * 0.5;
      const targetY = p.y + p.h * 0.5 - this.worldViewH * 0.56;

      const maxX = Math.max(0, this.levelDef.worldWidth - this.worldViewW);
      const maxY = Math.max(0, this.levelDef.worldHeight - this.worldViewH);

      this.camX = lerp(this.camX, clamp(targetX, 0, maxX), Math.min(1, dt * 6.5));
      this.camY = lerp(this.camY, clamp(targetY, 0, maxY), Math.min(1, dt * 5.2));
    }

    /* Рендер */
    _render() {
      ctx.save();
      ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);

      this._renderBackground();

      let sx = 0;
      let sy = 0;
      if (this.shakeTime > 0) {
        sx = (Math.random() - 0.5) * this.shakeAmp * 2;
        sy = (Math.random() - 0.5) * this.shakeAmp * 2;
      }

      ctx.save();
      ctx.scale(this.camScale, this.camScale);
      ctx.translate(-this.camX + sx, -this.camY + sy);

      this._renderMovingRails();
      this._renderDecorations();
      this._renderPlatforms();
      this._renderSprings();
      this._renderSpikes();
      this._renderCheckpoints();
      this._renderGoalPortal();
      this._renderCollectibles();
      this._renderEnemies();
      this._renderPlayer(); // Рисуем героя и на экране меню
      this._renderParticles();
      this._renderFloatingTexts();

      ctx.restore();

      // Дождь для Сектора 2
      if (this.biome.ambientType === "rain") {
        this._renderRainOverlay();
      }

      // Краткая вспышка при возврате на чекпоинт
      if (this.respawnFade > 0) {
        ctx.fillStyle = `rgba(56, 228, 216, ${this.respawnFade * 0.34})`;
        ctx.fillRect(0, 0, this.cssW, this.cssH);
      }

      ctx.restore();
    }

    _drawGearShape(x, y, radius, teeth, angle, fill, holeFill, stroke = null) {
      ctx.save();
      ctx.translate(x, y);
      ctx.rotate(angle);
      const innerR = radius * 0.78;
      const toothW = (Math.PI * 2) / (teeth * 2);

      ctx.beginPath();
      for (let i = 0; i < teeth; i++) {
        const a0 = i * toothW * 2;
        const a1 = a0 + toothW * 0.45;
        const a2 = a0 + toothW * 0.95;
        const a3 = a0 + toothW * 1.4;
        if (i === 0) ctx.moveTo(Math.cos(a0) * innerR, Math.sin(a0) * innerR);
        else ctx.lineTo(Math.cos(a0) * innerR, Math.sin(a0) * innerR);
        ctx.lineTo(Math.cos(a1) * radius, Math.sin(a1) * radius);
        ctx.lineTo(Math.cos(a2) * radius, Math.sin(a2) * radius);
        ctx.lineTo(Math.cos(a3) * innerR, Math.sin(a3) * innerR);
      }
      ctx.closePath();
      ctx.fillStyle = fill;
      ctx.fill();
      if (stroke) {
        ctx.strokeStyle = stroke;
        ctx.lineWidth = 1.5;
        ctx.stroke();
      }

      // Спицы / внутреннее кольцо
      if (holeFill) {
        ctx.fillStyle = holeFill;
        ctx.beginPath();
        ctx.arc(0, 0, radius * 0.3, 0, Math.PI * 2);
        ctx.fill();
        if (radius > 18) {
          for (let i = 0; i < 4; i++) {
            const ang = (i * Math.PI) / 2;
            ctx.beginPath();
            ctx.arc(Math.cos(ang) * radius * 0.54, Math.sin(ang) * radius * 0.54, radius * 0.14, 0, Math.PI * 2);
            ctx.fill();
          }
        }
      }
      ctx.restore();
    }

    _renderBackground() {
      const b = this.biome;
      const w = this.cssW;
      const h = this.cssH;

      // Градиент неба
      const sky = ctx.createLinearGradient(0, 0, 0, h);
      sky.addColorStop(0, b.skyTop);
      sky.addColorStop(0.56, b.skyMid);
      sky.addColorStop(1, b.skyBottom);
      ctx.fillStyle = sky;
      ctx.fillRect(0, 0, w, h);

      // Диск солнца / луны
      const cx = this.levelDef.theme === "clocktower" ? w * 0.78 : this.levelDef.theme === "aqueduct" ? w * 0.25 : w * 0.68;
      const cy = this.levelDef.theme === "terraces" ? h * 0.52 : h * 0.22;
      const cr = this.levelDef.theme === "terraces" ? Math.min(w, h) * 0.13 : Math.min(w, h) * 0.085;

      const glow = ctx.createRadialGradient(cx, cy, cr * 0.3, cx, cy, cr * 3.1);
      glow.addColorStop(0, b.sunGlow);
      glow.addColorStop(1, "rgba(0,0,0,0)");
      ctx.fillStyle = glow;
      ctx.beginPath();
      ctx.arc(cx, cy, cr * 3.1, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = b.sunColor;
      ctx.globalAlpha = this.levelDef.theme === "aqueduct" ? 0.55 : 0.92;
      ctx.beginPath();
      ctx.arc(cx, cy, cr, 0, Math.PI * 2);
      ctx.fill();
      ctx.globalAlpha = 1;

      // Вращающиеся фоновые шестерни
      for (const g of this.bgGears) {
        const gx = ((g.x - this.camX * 0.08) % (w + 300) + (w + 300)) % (w + 300) - 150;
        const gy = g.y * (h / 720);
        ctx.save();
        ctx.globalAlpha = g.alpha;
        const gearCol = this.levelDef.theme === "clocktower" ? "#D49A4A" : b.farSil;
        this._drawGearShape(gx, gy, g.r, g.teeth, g.angle, gearCol, b.skyMid);
        ctx.restore();
      }

      // Полосы облаков и дыма
      for (const c of this.clouds) {
        const px = ((c.x - this.camX * 0.06) % (w + 360) + (w + 360)) % (w + 360) - 180;
        const py = c.y * (h / 720);
        ctx.fillStyle = b.cloudShadow;
        ctx.fillRect(px, py + 5, c.w, c.h);
        ctx.fillStyle = b.cloudColor;
        ctx.fillRect(px - 8, py, c.w * 0.85, c.h * 0.82);
        ctx.fillRect(px + c.w * 0.25, py - c.h * 0.4, c.w * 0.45, c.h * 0.5);
      }

      // Силуэты фона для каждого биома
      if (this.levelDef.theme === "terraces") {
        this._renderFactorySkyline(0.12, h * 0.69, 220, b.farSil);
        this._renderFactorySkyline(0.24, h * 0.78, 175, b.midSil);
        this._renderArchedBridgeLayer(0.36, h * 0.86, 150, b.nearSil);
      } else if (this.levelDef.theme === "aqueduct") {
        this._renderArchedBridgeLayer(0.12, h * 0.64, 185, b.farSil);
        this._renderArchedBridgeLayer(0.26, h * 0.76, 145, b.midSil);
        this._renderFactorySkyline(0.38, h * 0.87, 190, b.nearSil);
      } else {
        this._renderSpireSkyline(0.12, h * 0.68, 190, b.farSil);
        this._renderSpireSkyline(0.26, h * 0.79, 155, b.midSil);
        this._renderArchedBridgeLayer(0.38, h * 0.88, 140, b.nearSil);
      }

      // Фоновые пылинки / искры
      if (b.ambientType !== "rain") {
        for (const a of this.ambientParticles) {
          const ax = ((a.x - this.camX * 0.45) % (w + 60) + (w + 60)) % (w + 60) - 30;
          const ay = ((a.y % (h + 60)) + (h + 60)) % (h + 60) - 30;
          ctx.save();
          ctx.globalAlpha = a.alpha;
          ctx.fillStyle = b.ambientType === "spark" ? (a.phase > 3 ? "#f2c374" : "#38e4d8") : "#f7dec0";
          ctx.fillRect(Math.round(ax), Math.round(ay), a.size, a.size);
          ctx.restore();
        }
      }
    }

    _renderFactorySkyline(parallax, baseY, step, color) {
      const w = this.cssW;
      const h = this.cssH;
      const offset = this.camX * parallax;
      const startI = Math.floor(offset / step) - 1;
      const endI = Math.ceil((offset + w) / step) + 2;

      ctx.fillStyle = color;
      ctx.fillRect(0, baseY, w, h - baseY);

      for (let i = startI; i <= endI; i++) {
        const x = Math.round(i * step - offset);
        const seed = Math.abs(Math.sin(i * 12.7 + 1.3));
        const bw = step * (0.48 + seed * 0.3);
        const bh = 36 + seed * 64;
        // Цех
        ctx.fillRect(x, baseY - bh, bw, bh + 4);
        // Дымоход
        const chW = 14 + (i % 2) * 5;
        const chH = bh + 38 + Math.abs(Math.cos(i * 4.3)) * 55;
        ctx.fillRect(x + bw * 0.2, baseY - chH, chW, chH);
        // Фонарный купол на части зданий
        if (Math.abs(i) % 2 === 0) {
          ctx.beginPath();
          ctx.arc(x + bw * 0.72, baseY - bh, bw * 0.24, Math.PI, 0);
          ctx.fill();
        }
        // Тёплые оконные щели
        if (parallax > 0.2) {
          ctx.fillStyle = "rgba(242, 195, 116, 0.26)";
          for (let wy = baseY - bh + 12; wy < baseY - 8; wy += 16) {
            ctx.fillRect(x + 12, wy, 8, 9);
            if (bw > 70) ctx.fillRect(x + 30, wy, 8, 9);
          }
          ctx.fillStyle = color;
        }
      }
    }

    _renderArchedBridgeLayer(parallax, baseY, step, color) {
      const w = this.cssW;
      const h = this.cssH;
      const offset = this.camX * parallax;
      const startI = Math.floor(offset / step) - 1;
      const endI = Math.ceil((offset + w) / step) + 2;

      ctx.fillStyle = color;
      // Верхнее полотно акведука
      ctx.fillRect(0, baseY - 58, w, 18);

      for (let i = startI; i <= endI; i++) {
        const x = Math.round(i * step - offset);
        const pierW = Math.round(step * 0.24);
        ctx.fillRect(x, baseY - 42, pierW, h - baseY + 50);
        // Свод арки между опорами
        const archW = step - pierW;
        ctx.beginPath();
        ctx.moveTo(x + pierW, baseY - 42);
        ctx.lineTo(x + step, baseY - 42);
        ctx.lineTo(x + step, baseY);
        ctx.arc(x + pierW + archW * 0.5, baseY, archW * 0.5, 0, Math.PI, true);
        ctx.closePath();
        ctx.fill();
      }
    }

    _renderSpireSkyline(parallax, baseY, step, color) {
      const w = this.cssW;
      const h = this.cssH;
      const offset = this.camX * parallax;
      const startI = Math.floor(offset / step) - 1;
      const endI = Math.ceil((offset + w) / step) + 2;

      ctx.fillStyle = color;
      ctx.fillRect(0, baseY, w, h - baseY);

      for (let i = startI; i <= endI; i++) {
        const x = Math.round(i * step - offset);
        const s = Math.abs(Math.sin(i * 9.4 + 0.8));
        const bw = step * 0.42;
        const bh = 60 + s * 95;
        ctx.fillRect(x, baseY - bh, bw, bh + 4);
        // Готический часовой шпиль
        ctx.beginPath();
        ctx.moveTo(x - 4, baseY - bh);
        ctx.lineTo(x + bw * 0.5, baseY - bh - 55 - s * 45);
        ctx.lineTo(x + bw + 4, baseY - bh);
        ctx.closePath();
        ctx.fill();
        // Светящийся циферблат
        if (Math.abs(i) % 2 === 1) {
          ctx.fillStyle = "rgba(242, 195, 116, 0.35)";
          ctx.beginPath();
          ctx.arc(x + bw * 0.5, baseY - bh + 24, 12, 0, Math.PI * 2);
          ctx.fill();
          ctx.fillStyle = color;
        }
      }
    }

    _renderRainOverlay() {
      ctx.save();
      ctx.strokeStyle = "rgba(186, 232, 236, 0.35)";
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      for (const r of this.rainStreaks) {
        const rx = ((r.x % (this.cssW + 80)) + (this.cssW + 80)) % (this.cssW + 80) - 40;
        const ry = r.y % (this.cssH + 60);
        ctx.moveTo(rx, ry);
        ctx.lineTo(rx - r.len * 0.28, ry + r.len);
      }
      ctx.stroke();
      ctx.restore();
    }

    _renderMovingRails() {
      for (const plat of this.platforms) {
        if (plat.type !== "moving") continue;
        const x1 = plat.baseX + plat.w * 0.5;
        const y1 = plat.baseY + plat.h * 0.5;
        const x2 = x1 + (plat.dx || 0);
        const y2 = y1 + (plat.dy || 0);

        ctx.save();
        // Двойная рельса с цепными звеньями
        ctx.strokeStyle = "rgba(20, 14, 18, 0.72)";
        ctx.lineWidth = 8;
        ctx.beginPath();
        ctx.moveTo(x1, y1);
        ctx.lineTo(x2, y2);
        ctx.stroke();

        ctx.strokeStyle = "rgba(212, 154, 74, 0.65)";
        ctx.lineWidth = 2.5;
        ctx.setLineDash([8, 6]);
        ctx.beginPath();
        ctx.moveTo(x1, y1);
        ctx.lineTo(x2, y2);
        ctx.stroke();
        ctx.setLineDash([]);

        // Клёпаные конечные упоры
        for (const [ex, ey] of [[x1, y1], [x2, y2]]) {
          ctx.fillStyle = "#261E24";
          ctx.fillRect(ex - 7, ey - 7, 14, 14);
          ctx.strokeStyle = "#D49A4A";
          ctx.lineWidth = 2;
          ctx.strokeRect(ex - 7, ey - 7, 14, 14);
          ctx.fillStyle = "#38e4d8";
          ctx.fillRect(ex - 2, ey - 2, 4, 4);
        }
        ctx.restore();
      }
    }

    _renderDecorations() {
      for (const d of this.decorations) {
        if (d.x < this.camX - 160 || d.x > this.camX + this.worldViewW + 160) continue;
        const s = d.scale || 1;
        ctx.save();
        ctx.translate(d.x, d.y);

        if (d.type === "stack") {
          const sh = d.h || 110;
          ctx.fillStyle = "#3A2729";
          ctx.fillRect(-13, -sh, 26, sh);
          ctx.fillStyle = "#5B3B36";
          ctx.fillRect(-13, -sh, 9, sh);
          // Латунные обручи
          ctx.fillStyle = "#D49A4A";
          ctx.fillRect(-16, -sh, 32, 8);
          ctx.fillRect(-15, -sh * 0.55, 30, 5);
          ctx.fillRect(-16, -10, 32, 10);
          // Дымок
          const puff = (this.time * 24 + d.x) % 36;
          ctx.fillStyle = "rgba(235, 220, 200, 0.25)";
          ctx.beginPath();
          ctx.arc(Math.sin(this.time * 2 + d.x) * 6, -sh - 10 - puff, 10 + puff * 0.35, 0, Math.PI * 2);
          ctx.fill();
        } else if (d.type === "pipe") {
          const ph = d.h || 60;
          ctx.fillStyle = "#7D482E";
          ctx.fillRect(-7, -ph, 14, ph);
          ctx.fillStyle = "#B86B43";
          ctx.fillRect(-7, -ph, 5, ph);
          // Фланец
          ctx.fillStyle = "#D49A4A";
          ctx.fillRect(-11, -ph, 22, 7);
          ctx.fillRect(-10, -ph * 0.45, 20, 5);
        } else if (d.type === "crate") {
          const cw = 30 * s;
          ctx.fillStyle = "#4D3127";
          ctx.fillRect(-cw * 0.5, -cw, cw, cw);
          ctx.strokeStyle = "#B86B43";
          ctx.lineWidth = 2;
          ctx.strokeRect(-cw * 0.5, -cw, cw, cw);
          ctx.beginPath();
          ctx.moveTo(-cw * 0.5, -cw);
          ctx.lineTo(cw * 0.5, 0);
          ctx.moveTo(cw * 0.5, -cw);
          ctx.lineTo(-cw * 0.5, 0);
          ctx.stroke();
          // Угловые заклёпки
          ctx.fillStyle = "#F2C374";
          ctx.fillRect(-cw * 0.5 + 3, -cw + 3, 3, 3);
          ctx.fillRect(cw * 0.5 - 6, -cw + 3, 3, 3);
        } else if (d.type === "lantern") {
          const glow = 0.24 + Math.sin(this.time * 5 + d.x) * 0.05;
          ctx.fillStyle = "#2A2024";
          ctx.fillRect(-2.5, -48, 5, 48);
          ctx.fillRect(-8, -48, 16, 4);
          // Тёплое свечение
          ctx.fillStyle = `rgba(247, 198, 114, ${glow.toFixed(2)})`;
          ctx.beginPath();
          ctx.arc(0, -39, 22, 0, Math.PI * 2);
          ctx.fill();
          // Плафон
          ctx.fillStyle = "#D49A4A";
          ctx.fillRect(-7, -45, 14, 13);
          ctx.fillStyle = "#FFE5A3";
          ctx.fillRect(-4.5, -42, 9, 7);
          ctx.fillStyle = "#1E161A";
          ctx.fillRect(-9, -46, 18, 3);
        } else if (d.type === "arch") {
          const ah = d.h || 110;
          ctx.fillStyle = "#2F4349";
          ctx.fillRect(-16, -ah, 32, ah);
          ctx.fillStyle = "#4E6E6E";
          ctx.fillRect(-20, -ah - 8, 40, 10);
          ctx.fillRect(-19, -10, 38, 10);
          ctx.fillStyle = "rgba(156, 209, 197, 0.2)";
          ctx.fillRect(-14, -ah, 6, ah);
        } else if (d.type === "clockgear") {
          this._drawGearShape(0, -28 * s, 28 * s, 10, this.time * 0.5 + d.x * 0.01, "#70491E", "#1B131F", "#D49A4A");
        } else if (d.type === "sign") {
          ctx.fillStyle = "#2B2022";
          ctx.fillRect(-3, -36, 6, 36);
          ctx.fillStyle = "#1A141A";
          ctx.strokeStyle = "#D49A4A";
          ctx.lineWidth = 2;
          ctx.fillRect(-18, -44, 36, 20);
          ctx.strokeRect(-18, -44, 36, 20);
          ctx.fillStyle = "#38e4d8";
          ctx.font = "bold 14px monospace";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(d.text || "→", 0, -34);
        }
        ctx.restore();
      }
    }

    _renderPlatforms() {
      const b = this.biome;
      for (const plat of this.platforms) {
        if (plat.x + plat.w < this.camX - 40 || plat.x > this.camX + this.worldViewW + 40) continue;

        if (plat.type === "crumble" && plat.state === "gone") {
          ctx.save();
          ctx.strokeStyle = "rgba(212, 154, 74, 0.34)";
          ctx.setLineDash([6, 5]);
          ctx.lineWidth = 2;
          ctx.strokeRect(plat.x + 1, plat.y + 1, plat.w - 2, plat.h - 2);
          ctx.restore();
          continue;
        }

        ctx.save();
        let drawX = Math.round(plat.x);
        let drawY = Math.round(plat.y);

        if (plat.type === "crumble" && plat.state === "shaking") {
          drawX += Math.round((Math.random() - 0.5) * 6);
          drawY += Math.round((Math.random() - 0.5) * 3);
        } else if (plat.type === "crumble" && plat.state === "respawning") {
          ctx.globalAlpha = 1 - plat.timer / 0.28;
        }

        if (plat.type === "oneway") {
          // Клёпаный металлический мостик с фермой
          ctx.fillStyle = b.onewayBody;
          ctx.fillRect(drawX, drawY + 6, plat.w, plat.h - 6);
          ctx.strokeStyle = b.platGrid;
          ctx.lineWidth = 1.5;
          ctx.beginPath();
          for (let tx = drawX + 8; tx < drawX + plat.w - 8; tx += 18) {
            ctx.moveTo(tx, drawY + 6);
            ctx.lineTo(tx + 9, drawY + plat.h - 1);
            ctx.lineTo(tx + 18, drawY + 6);
          }
          ctx.stroke();
          ctx.fillStyle = b.onewayTop;
          ctx.fillRect(drawX, drawY, plat.w, 8);
          ctx.fillStyle = b.platTopHighlight;
          ctx.fillRect(drawX + 2, drawY + 1, plat.w - 4, 2);
          ctx.fillStyle = "#1B1218";
          ctx.fillRect(drawX, drawY + 8, plat.w, 2);
        } else if (plat.type === "moving") {
          // Рельсовый лифт / вагонетка
          ctx.fillStyle = "#2A242D";
          ctx.fillRect(drawX, drawY + 4, plat.w, plat.h - 4);
          ctx.strokeStyle = "#D49A4A";
          ctx.lineWidth = 2;
          ctx.strokeRect(drawX + 1, drawY + 1, plat.w - 2, plat.h - 2);
          ctx.fillStyle = "#D49A4A";
          ctx.fillRect(drawX, drawY, plat.w, 7);
          ctx.fillStyle = "#F7D388";
          ctx.fillRect(drawX + 4, drawY + 1, plat.w - 8, 2);
          // Индикаторные огни
          ctx.fillStyle = "#38e4d8";
          ctx.fillRect(drawX + 10, drawY + plat.h - 9, 6, 4);
          ctx.fillRect(drawX + plat.w - 16, drawY + plat.h - 9, 6, 4);
          // Центральная заклёпка
          ctx.fillStyle = "#F2C374";
          ctx.fillRect(drawX + plat.w * 0.5 - 2, drawY + plat.h - 9, 4, 4);
        } else if (plat.type === "crumble") {
          // Хрупкий стеклянно-сланцевый настил в медной раме
          ctx.fillStyle = plat.state === "shaking" ? "#9C4A46" : b.crumbleGlass;
          ctx.fillRect(drawX + 2, drawY + 2, plat.w - 4, plat.h - 4);
          ctx.strokeStyle = plat.state === "shaking" ? "#F7C588" : b.crumbleFrame;
          ctx.lineWidth = 2.5;
          ctx.strokeRect(drawX + 1, drawY + 1, plat.w - 2, plat.h - 2);
          // Светлые блики стекла
          ctx.fillStyle = "rgba(255, 255, 255, 0.2)";
          ctx.fillRect(drawX + 6, drawY + 4, plat.w - 12, 4);
          // Трещины
          ctx.strokeStyle = plat.state === "shaking" ? "#FFE4A3" : "rgba(18, 12, 16, 0.72)";
          ctx.lineWidth = 2;
          ctx.beginPath();
          ctx.moveTo(drawX + plat.w * 0.26, drawY + 2);
          ctx.lineTo(drawX + plat.w * 0.34, drawY + plat.h * 0.56);
          ctx.lineTo(drawX + plat.w * 0.22, drawY + plat.h - 2);
          ctx.moveTo(drawX + plat.w * 0.68, drawY + 2);
          ctx.lineTo(drawX + plat.w * 0.6, drawY + plat.h * 0.62);
          ctx.lineTo(drawX + plat.w * 0.74, drawY + plat.h - 2);
          ctx.stroke();
        } else {
          // Блоки с сеткой швов
          const bodyGrad = ctx.createLinearGradient(0, drawY, 0, drawY + Math.min(plat.h, 190));
          bodyGrad.addColorStop(0, b.platBody);
          bodyGrad.addColorStop(1, b.platBodyDark);
          ctx.fillStyle = bodyGrad;
          ctx.fillRect(drawX, drawY, plat.w, plat.h);

          // Швы кладки
          ctx.strokeStyle = b.platGrid;
          ctx.lineWidth = 1.5;
          const tileW = 36;
          const tileH = 24;
          const maxRowsY = Math.min(drawY + plat.h, this.camY + this.worldViewH + 40);
          ctx.beginPath();
          for (let ry = drawY + 14; ry < maxRowsY; ry += tileH) {
            ctx.moveTo(drawX, ry);
            ctx.lineTo(drawX + plat.w, ry);
            const rowIdx = Math.floor((ry - drawY) / tileH);
            const stagger = (rowIdx % 2) * (tileW * 0.5);
            for (let rx = drawX + stagger; rx < drawX + plat.w; rx += tileW) {
              ctx.moveTo(rx, ry);
              ctx.lineTo(rx, Math.min(ry + tileH, drawY + plat.h));
            }
          }
          ctx.stroke();

          // Тёмный кант под верхней плитой
          ctx.fillStyle = b.platTopDark;
          ctx.fillRect(drawX, drawY + 10, plat.w, 6);

          // Верхняя бронеплита
          ctx.fillStyle = b.platTop;
          ctx.fillRect(drawX, drawY, plat.w, 11);
          ctx.fillStyle = b.platTopHighlight;
          ctx.fillRect(drawX + 2, drawY + 1, plat.w - 4, 3);

          // Заклёпки на верхней плите
          ctx.fillStyle = b.platRivet;
          for (let rx = drawX + 10; rx < drawX + plat.w - 6; rx += 28) {
            ctx.fillRect(rx, drawY + 6, 3, 3);
          }

          // Чёткая окантовка по бокам
          ctx.strokeStyle = "rgba(0, 0, 0, 0.45)";
          ctx.lineWidth = 2;
          ctx.strokeRect(drawX + 1, drawY + 1, plat.w - 2, plat.h - 2);
        }
        ctx.restore();
      }
    }

    _renderSprings() {
      for (const s of this.springs) {
        const comp = s.compress * 8;
        const baseY = s.y;
        const topY = s.y - s.h + comp;

        // Тяжёлый чугунный цилиндр
        ctx.fillStyle = "#2A242D";
        ctx.fillRect(s.x - 16, baseY - 9, 32, 9);
        ctx.strokeStyle = "#D49A4A";
        ctx.lineWidth = 1.5;
        ctx.strokeRect(s.x - 16, baseY - 9, 32, 9);

        // Латунный шток поршня
        ctx.fillStyle = "#D49A4A";
        ctx.fillRect(s.x - 6, topY + 6, 12, Math.max(2, baseY - 9 - (topY + 6)));
        ctx.fillStyle = "#FFE3A8";
        ctx.fillRect(s.x - 3, topY + 6, 3, Math.max(2, baseY - 9 - (topY + 6)));

        // Боковые трубки давления
        ctx.fillStyle = "#52434A";
        ctx.fillRect(s.x - 13, baseY - 12, 4, 12);
        ctx.fillRect(s.x + 9, baseY - 12, 4, 12);

        // Предупреждающая платформа поршня
        ctx.fillStyle = "#E05A3E";
        ctx.fillRect(s.x - 20, topY, 40, 8);
        ctx.fillStyle = "#F2C374";
        ctx.fillRect(s.x - 16, topY, 8, 8);
        ctx.fillRect(s.x + 8, topY, 8, 8);
        ctx.strokeStyle = "#181016";
        ctx.lineWidth = 1.5;
        ctx.strokeRect(s.x - 20, topY, 40, 8);
      }
    }

    _renderSpikes() {
      const pulse = 0.72 + Math.sin(this.time * 7) * 0.25;
      for (const sp of this.spikes) {
        // Раскалённая решётка основания
        ctx.fillStyle = "#2A1618";
        ctx.fillRect(sp.x, sp.y - 5, sp.w, 5);
        ctx.fillStyle = `rgba(255, 112, 48, ${pulse.toFixed(2)})`;
        ctx.fillRect(sp.x + 2, sp.y - 4, sp.w - 4, 3);

        for (let i = 0; i < sp.count; i++) {
          const tx = sp.x + i * sp.unitW;
          // Стальной зубец
          ctx.fillStyle = "#36272B";
          ctx.beginPath();
          ctx.moveTo(tx + 2, sp.y - 3);
          ctx.lineTo(tx + sp.unitW * 0.5, sp.y - sp.h);
          ctx.lineTo(tx + sp.unitW - 2, sp.y - 3);
          ctx.closePath();
          ctx.fill();

          // Раскалённое остриё печи
          ctx.fillStyle = "#FF8B3D";
          ctx.beginPath();
          ctx.moveTo(tx + sp.unitW * 0.5 - 4, sp.y - sp.h * 0.45);
          ctx.lineTo(tx + sp.unitW * 0.5, sp.y - sp.h);
          ctx.lineTo(tx + sp.unitW * 0.5 + 4, sp.y - sp.h * 0.45);
          ctx.closePath();
          ctx.fill();
        }
      }
    }

    _renderCheckpoints() {
      for (const cp of this.checkpoints) {
        const popScale = 1 + Math.sin(cp.pop * Math.PI) * 0.2;
        ctx.save();
        ctx.translate(cp.x, cp.y);
        ctx.scale(popScale, popScale);

        // Постамент
        ctx.fillStyle = "#2E2429";
        ctx.fillRect(-10, -8, 20, 8);
        // Стойка
        ctx.fillStyle = "#7D5630";
        ctx.fillRect(-3, -64, 6, 56);
        ctx.fillStyle = "#D49A4A";
        ctx.fillRect(-2, -64, 2, 56);

        // Корпус фонаря
        ctx.fillStyle = "#241B20";
        ctx.fillRect(-12, -72, 24, 5);
        ctx.fillRect(-11, -48, 22, 5);
        ctx.strokeStyle = "#D49A4A";
        ctx.lineWidth = 2;
        ctx.strokeRect(-9, -67, 18, 19);

        if (cp.active) {
          const glowR = 32 + Math.sin(cp.pulse) * 5;
          const aura = ctx.createRadialGradient(0, -58, 4, 0, -58, glowR);
          aura.addColorStop(0, "rgba(56, 228, 216, 0.72)");
          aura.addColorStop(1, "rgba(56, 228, 216, 0)");
          ctx.fillStyle = aura;
          ctx.beginPath();
          ctx.arc(0, -58, glowR, 0, Math.PI * 2);
          ctx.fill();

          const flick = Math.sin(this.time * 18 + cp.x) * 2.5;
          ctx.fillStyle = "#38e4d8";
          ctx.beginPath();
          ctx.moveTo(-5, -51);
          ctx.quadraticCurveTo(0, -68 - flick, 5, -51);
          ctx.closePath();
          ctx.fill();
          ctx.fillStyle = "#E0FFFD";
          ctx.fillRect(-2, -59, 4, 7);
        } else {
          ctx.fillStyle = "#3D3944";
          ctx.fillRect(-6, -65, 12, 15);
        }
        ctx.restore();
      }
    }

    _renderGoalPortal() {
      const gx = this.goal.x;
      const gy = this.goal.y;
      const pulse = 1 + Math.sin(this.time * 4.2) * 0.08;

      ctx.save();
      ctx.translate(gx, gy);

      // Тяжёлый ступенчатый постамент
      ctx.fillStyle = "#241D26";
      ctx.fillRect(-44, -14, 88, 14);
      ctx.fillStyle = "#D49A4A";
      ctx.fillRect(-40, -14, 80, 4);
      ctx.fillRect(-32, -22, 64, 8);

      // Вертикальное свечение индукции
      const beam = ctx.createLinearGradient(0, -22, 0, -150);
      beam.addColorStop(0, "rgba(56, 228, 216, 0.34)");
      beam.addColorStop(1, "rgba(56, 228, 216, 0)");
      ctx.fillStyle = beam;
      ctx.fillRect(-26, -150, 52, 128);

      // Две медные катушки Тесла слева и справа
      for (const side of [-1, 1]) {
        const px = side * 30;
        ctx.fillStyle = "#3A2C2E";
        ctx.fillRect(px - 6, -98, 12, 78);
        // Медные витки
        ctx.fillStyle = "#C97D45";
        for (let wy = -88; wy < -24; wy += 10) {
          ctx.fillRect(px - 8, wy, 16, 5);
        }
        // Верхний шар-терминал
        ctx.fillStyle = "#D49A4A";
        ctx.beginPath();
        ctx.arc(px, -104, 10, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = "#FFE8B0";
        ctx.beginPath();
        ctx.arc(px - 3, -107, 3.5, 0, Math.PI * 2);
        ctx.fill();
      }

      // Мерцающее ядро портала
      const aura = ctx.createRadialGradient(0, -64, 6, 0, -64, 46 * pulse);
      aura.addColorStop(0, "rgba(190, 255, 250, 0.85)");
      aura.addColorStop(0.55, "rgba(56, 228, 216, 0.38)");
      aura.addColorStop(1, "rgba(56, 228, 216, 0)");
      ctx.fillStyle = aura;
      ctx.beginPath();
      ctx.arc(0, -64, 46 * pulse, 0, Math.PI * 2);
      ctx.fill();

      // Анимированные электрические дуги между катушками
      for (let arcIdx = 0; arcIdx < 2; arcIdx++) {
        const ay = arcIdx === 0 ? -104 : -68;
        ctx.strokeStyle = arcIdx === 0 ? "#E6FFFD" : "#F2C374";
        ctx.lineWidth = arcIdx === 0 ? 3 : 2;
        ctx.beginPath();
        ctx.moveTo(-22, ay);
        for (let step = 1; step <= 5; step++) {
          const lx = -22 + (44 * step) / 6;
          const jitter = Math.sin(this.time * 28 + step * 3.7 + arcIdx * 5) * 10;
          ctx.lineTo(lx, ay + jitter);
        }
        ctx.lineTo(22, ay);
        ctx.stroke();
      }

      ctx.restore();
    }

    _renderCollectibles() {
      // Вращающиеся латунные шестерни
      for (const c of this.coins) {
        if (c.collected) continue;
        if (c.x < this.camX - 40 || c.x > this.camX + this.worldViewW + 40) continue;
        const bob = Math.sin(c.phase) * 3.5;
        this._drawGearShape(
          c.x,
          c.y + bob,
          12,
          8,
          c.phase * 0.9,
          "#E6A84C",
          "#21161C",
          "#FFF0C2"
        );
      }

      // Гранёные бирюзовые осколки эфира
      for (const g of this.gems) {
        if (g.collected) continue;
        const bob = Math.sin(g.phase) * 5;
        const glowR = 26 + Math.sin(g.phase * 1.8) * 4;

        ctx.save();
        ctx.translate(g.x, g.y + bob);

        const grad = ctx.createRadialGradient(0, 0, 3, 0, 0, glowR);
        grad.addColorStop(0, "rgba(56, 228, 216, 0.72)");
        grad.addColorStop(1, "rgba(56, 228, 216, 0)");
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(0, 0, glowR, 0, Math.PI * 2);
        ctx.fill();

        const gGrad = ctx.createLinearGradient(-10, -18, 12, 18);
        gGrad.addColorStop(0, "#E0FFFD");
        gGrad.addColorStop(0.5, "#38e4d8");
        gGrad.addColorStop(1, "#0B7275");
        ctx.fillStyle = gGrad;
        ctx.strokeStyle = "#F4FFFE";
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        ctx.moveTo(0, -18);
        ctx.lineTo(12, -6);
        ctx.lineTo(9, 13);
        ctx.lineTo(0, 18);
        ctx.lineTo(-9, 13);
        ctx.lineTo(-12, -6);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();

        // Внутренняя грань
        ctx.fillStyle = "rgba(255, 255, 255, 0.55)";
        ctx.beginPath();
        ctx.moveTo(0, -14);
        ctx.lineTo(5, -4);
        ctx.lineTo(0, 2);
        ctx.lineTo(-5, -4);
        ctx.closePath();
        ctx.fill();

        // Орбитальная искра
        const ox = Math.cos(g.phase * 1.9) * 18;
        const oy = Math.sin(g.phase * 1.9) * 9;
        ctx.fillStyle = "#F2C374";
        ctx.fillRect(ox - 2, oy - 2, 4, 4);

        ctx.restore();
      }
    }

    _renderEnemies() {
      const b = this.biome;
      for (const e of this.enemies) {
        if (!e.alive) continue;
        if (e.x + e.w < this.camX - 60 || e.x > this.camX + this.worldViewW + 60) continue;

        ctx.save();
        const cx = e.x + e.w * 0.5;
        const cy = e.y + e.h;

        if (e.type === "beetle") {
          // Клёпаный медный жук
          ctx.translate(cx, cy);
          ctx.scale(e.dir, 1);

          // Вращающийся заводной ключик на спине
          const keySpin = Math.abs(Math.sin(e.phase * 1.5)) * 7;
          ctx.fillStyle = "#F2C374";
          ctx.fillRect(-10, -34, 4, 10);
          ctx.fillRect(-10 - keySpin * 0.5, -38, Math.max(3, keySpin + 4), 5);

          // Семенящие лапки
          const leg = Math.sin(e.phase * 3.2) * 3;
          ctx.fillStyle = "#2E1C1A";
          ctx.fillRect(-13 + leg, -6, 6, 6);
          ctx.fillRect(-2 - leg, -6, 6, 6);
          ctx.fillRect(9 + leg, -6, 6, 6);

          // Медный панцирь
          ctx.fillStyle = b.beetleDark;
          ctx.beginPath();
          ctx.arc(0, -12, 18, Math.PI, 0);
          ctx.lineTo(18, -4);
          ctx.lineTo(-18, -4);
          ctx.closePath();
          ctx.fill();

          ctx.fillStyle = b.beetleShell;
          ctx.beginPath();
          ctx.arc(0, -13, 15.5, Math.PI, 0);
          ctx.lineTo(15.5, -6);
          ctx.lineTo(-15.5, -6);
          ctx.closePath();
          ctx.fill();

          // Шов сегмента и заклёпки
          ctx.fillStyle = b.beetleHighlight;
          ctx.fillRect(-10, -19, 8, 3);
          ctx.fillRect(-3, -24, 3, 3);
          ctx.fillRect(-12, -11, 3, 3);

          // Светящийся янтарный глаз
          ctx.fillStyle = "#1B1214";
          ctx.fillRect(6, -16, 9, 7);
          ctx.fillStyle = "#FFB43B";
          ctx.fillRect(8, -14, 6, 3);
        } else if (e.type === "drone") {
          // Латунный орнитоптер-дрон
          const wing = Math.sin(e.phase * 3.2) * 14;
          ctx.translate(cx, e.y + e.h * 0.5);
          ctx.scale(e.dir, 1);

          // Каркасные крылья
          ctx.strokeStyle = "#F2C374";
          ctx.lineWidth = 2;
          ctx.fillStyle = "rgba(56, 228, 216, 0.22)";
          for (const dir of [-1, 1]) {
            ctx.beginPath();
            ctx.moveTo(dir * 6, -2);
            ctx.lineTo(dir * 26, -16 + wing);
            ctx.lineTo(dir * 30, 2 + wing * 0.6);
            ctx.lineTo(dir * 10, 6);
            ctx.closePath();
            ctx.fill();
            ctx.stroke();
          }

          // Хвостовой стабилизатор
          ctx.fillStyle = "#7D5630";
          ctx.fillRect(-18, -4, 8, 6);

          // Латунный корпус
          ctx.fillStyle = "#9C652D";
          ctx.fillRect(-12, -9, 24, 18);
          ctx.strokeStyle = "#F2C374";
          ctx.lineWidth = 2;
          ctx.strokeRect(-12, -9, 24, 18);

          // Оптический визор
          ctx.fillStyle = "#161118";
          ctx.fillRect(2, -4, 9, 8);
          ctx.fillStyle = "#38e4d8";
          ctx.fillRect(4, -2, 6, 4);

          // Нижний огонёк двигателя
          ctx.fillStyle = "#FFB43B";
          ctx.fillRect(-4, 9, 8, 3);
        } else if (e.type === "ram") {
          // Паровой таран (2 HP брони)
          ctx.translate(cx, cy);
          const shake = e.aiState === "telegraph" ? (Math.random() - 0.5) * 4 : 0;
          ctx.translate(shake, 0);

          if (e.aiState === "telegraph") {
            ctx.fillStyle = "#FF6D4C";
            ctx.font = "900 22px monospace";
            ctx.textAlign = "center";
            ctx.fillText("!", 0, -52);
          } else if (e.aiState === "stunned") {
            for (let s = 0; s < 3; s++) {
              const ang = this.time * 7 + (s * Math.PI * 2) / 3;
              ctx.fillStyle = "#F2C374";
              ctx.fillRect(Math.cos(ang) * 16 - 2, -46 + Math.sin(ang) * 5 - 2, 4, 4);
            }
          }

          ctx.scale(e.dir, 1);

          // Дымовая труба на спине
          ctx.fillStyle = "#2E252C";
          ctx.fillRect(-16, -48, 10, 14);
          ctx.fillStyle = "#D49A4A";
          ctx.fillRect(-18, -50, 14, 4);

          // Гусеницы / тяжёлые ноги
          const leg = e.aiState === "charge" ? Math.sin(e.phase * 5) * 5 : Math.sin(e.phase * 2) * 2.5;
          ctx.fillStyle = "#19131B";
          ctx.fillRect(-17 + leg, -8, 12, 8);
          ctx.fillRect(4 - leg, -8, 12, 8);

          // Бронированный котёл
          ctx.fillStyle = e.hp > 1 ? "#3B343F" : "#6E2326";
          ctx.fillRect(-21, -36, 42, 30);
          ctx.strokeStyle = e.aiState === "charge" || e.aiState === "telegraph"
            ? "#FF6D4C"
            : e.hp > 1
              ? "#D49A4A"
              : "#FF9F7A";
          ctx.lineWidth = 2.5;
          ctx.strokeRect(-21, -36, 42, 30);

          // Передний чугунный таран-отвал (если броня цела)
          if (e.hp > 1) {
            ctx.fillStyle = "#A3A0A8";
            ctx.beginPath();
            ctx.moveTo(21, -28);
            ctx.lineTo(31, -8);
            ctx.lineTo(21, -8);
            ctx.closePath();
            ctx.fill();
            ctx.strokeStyle = "#1D161E";
            ctx.lineWidth = 1.5;
            ctx.stroke();
          }

          // Манометр на борту
          ctx.fillStyle = "#F7E9CE";
          ctx.beginPath();
          ctx.arc(-6, -21, 5, 0, Math.PI * 2);
          ctx.fill();
          ctx.fillStyle = e.hp > 1 ? "#2B2229" : "#E0463B";
          ctx.fillRect(-6, -25, 2, 5);

          // Раскалённый визор топки
          ctx.fillStyle = e.aiState === "charge" || e.aiState === "telegraph" ? "#FF3B30" : "#FF9633";
          ctx.fillRect(5, -27, 13, 7);
        }
        ctx.restore();
      }
    }

    _renderPlayer() {
      const p = this.player;
      if (p.invulnTimer > 0 && Math.floor(p.invulnTimer * 16) % 2 === 0) {
        return;
      }

      ctx.save();
      const footX = p.x + p.w * 0.5;
      const footY = p.y + p.h;
      ctx.translate(footX, footY);
      ctx.scale(p.scaleX * p.facing, p.scaleY);

      // Поршневые ножки
      const stride = p.onGround ? Math.sin(p.runCycle) * 6.5 : p.vy < 0 ? 4.5 : -4;
      ctx.fillStyle = "#2E262E";
      ctx.fillRect(-9 - stride * 0.6, -11, 8, 11);
      ctx.fillRect(1 + stride * 0.6, -11, 8, 11);
      // Латунные наколенники
      ctx.fillStyle = "#D49A4A";
      ctx.fillRect(-9 - stride * 0.6, -4, 8, 3);
      ctx.fillRect(1 + stride * 0.6, -4, 8, 3);

      // Вращающийся медный ключик-антенна сзади/сверху
      const keyW = Math.max(3, Math.abs(Math.cos(p.keyAngle)) * 12);
      ctx.fillStyle = "#B86B43";
      ctx.fillRect(-14, -29, 6, 4);
      ctx.fillRect(-16, -34, 3, 14);
      ctx.fillStyle = "#F2C374";
      ctx.fillRect(-15 - keyW * 0.5, -36, keyW, 5);
      ctx.fillRect(-15 - keyW * 0.5, -24, keyW, 5);

      // Верхний штырь-антенна
      ctx.fillStyle = "#B86B43";
      ctx.fillRect(-1, -49, 2, 7);
      ctx.fillStyle = "#38e4d8";
      ctx.fillRect(-2.5, -52, 5, 4);

      // Латунный корпус курьера
      ctx.fillStyle = "#B87A35";
      ctx.fillRect(-11, -25, 22, 16);
      ctx.strokeStyle = "#4A2C14";
      ctx.lineWidth = 1.5;
      ctx.strokeRect(-11, -25, 22, 16);

      // Ремень и датчик-манометр на груди
      ctx.fillStyle = "#261B1F";
      ctx.fillRect(-11, -14, 22, 4);
      ctx.fillStyle = "#38e4d8";
      ctx.fillRect(-2, -21, 7, 5);
      ctx.fillStyle = "#F7D388";
      ctx.fillRect(1, -14, 5, 4);

      // Клёпаный купольный шлем
      ctx.fillStyle = "#D49A4A";
      ctx.beginPath();
      ctx.arc(0, -32, 12.5, Math.PI, 0);
      ctx.lineTo(12.5, -24);
      ctx.lineTo(-12.5, -24);
      ctx.closePath();
      ctx.fill();
      ctx.strokeStyle = "#5B3818";
      ctx.lineWidth = 1.5;
      ctx.stroke();

      // Блик на куполе и заклёпки
      ctx.fillStyle = "#FFE5A8";
      ctx.beginPath();
      ctx.arc(-4, -37, 4, Math.PI, 0);
      ctx.fill();
      ctx.fillStyle = "#4A2C14";
      ctx.fillRect(-9, -27, 2.5, 2.5);
      ctx.fillRect(7, -27, 2.5, 2.5);

      // Светящийся бирюзовый фонарь-визор
      ctx.fillStyle = "#161119";
      ctx.fillRect(-1, -35, 13, 8);
      const visorGlow = 0.78 + Math.sin(this.time * 8) * 0.2;
      ctx.fillStyle = `rgba(56, 228, 216, ${visorGlow.toFixed(2)})`;
      ctx.fillRect(1, -33, 10, 4);
      ctx.fillStyle = "#E8FFFD";
      ctx.fillRect(4, -33, 5, 2);

      ctx.restore();
    }

    _renderParticles() {
      for (const pt of this.particles) {
        ctx.save();
        ctx.globalAlpha = clamp(pt.life / pt.maxLife, 0, 1);
        ctx.fillStyle = pt.color;
        if (pt.square) {
          ctx.fillRect(pt.x - pt.size * 0.5, pt.y - pt.size * 0.5, pt.size, pt.size);
        } else {
          ctx.beginPath();
          ctx.arc(pt.x, pt.y, pt.size, 0, Math.PI * 2);
          ctx.fill();
        }
        ctx.restore();
      }
    }

    _renderFloatingTexts() {
      ctx.save();
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      for (const ft of this.floatingTexts) {
        const alpha = clamp(ft.life / ft.maxLife, 0, 1);
        ctx.globalAlpha = alpha;
        ctx.font = `500 ${Math.round(14 * ft.scale)}px "IBM Plex Mono", "Consolas", monospace`;
        ctx.lineWidth = 3;
        ctx.strokeStyle = "rgba(18, 16, 18, 0.85)";
        ctx.strokeText(ft.text, ft.x, ft.y);
        ctx.fillStyle = ft.color;
        ctx.fillText(ft.text, ft.x, ft.y);
      }
      ctx.restore();
    }
  }

  /* Инициализация */
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      window.ironSparkGame = new IronSparkGame();
    });
  } else {
    window.ironSparkGame = new IronSparkGame();
  }
})();
