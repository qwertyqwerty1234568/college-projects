/*
 * Описание трёх секторов игры.
 * Параметры физики из js/engine.js:
 * - игрок: 28×40 px, скорость: 295 px/s, гравитация: 1580 px/s²
 * - прыжок (v=-610): высота ≈ 118 px, дальность ≈ 220 px
 * - двойной прыжок (v=-565): суммарная высота ≈ 219 px, дальность ≈ 364 px
 * - поршень (v=-860..-900): высота ≈ 234–256 px
 */
(function () {
  "use strict";

  function cogLine(startX, y, count, step = 38) {
    const list = [];
    for (let i = 0; i < count; i++) {
      list.push({ x: Math.round(startX + i * step), y: Math.round(y) });
    }
    return list;
  }

  function cogArc(startX, endX, baseY, arcHeight, count) {
    const list = [];
    for (let i = 0; i < count; i++) {
      const t = count === 1 ? 0.5 : i / (count - 1);
      const x = startX + (endX - startX) * t;
      const y = baseY - Math.sin(t * Math.PI) * arcHeight;
      list.push({ x: Math.round(x), y: Math.round(y) });
    }
    return list;
  }

  const LEVELS = [
    // Сектор 1: Медные Террасы
    {
      id: 0,
      number: 1,
      code: "SEC-01",
      name: "Медные Террасы",
      subtitle: "Литейные ярусы, медные шестерни и первые автоматоны",
      theme: "terraces",
      worldWidth: 4000,
      worldHeight: 780,
      spawn: { x: 76, y: 540 },
      goal: { x: 3860, y: 460 },
      platforms: [
        // P0: старт
        { x: 0, y: 580, w: 540, h: 220, type: "solid" },
        // P1: первая терраса
        { x: 620, y: 520, w: 260, h: 280, type: "solid" },
        // P2: Решётчатый мостик
        { x: 940, y: 470, w: 170, h: 20, type: "oneway" },
        // P3: Двор литейной (жук #2)
        { x: 1170, y: 530, w: 430, h: 270, type: "solid" },
        // P4: Верхняя галерея из труб
        { x: 1265, y: 420, w: 210, h: 18, type: "oneway" },
        // P5: Секретная антресоль (Осколок #1)
        { x: 1485, y: 332, w: 125, h: 18, type: "oneway" },
        // P6: хрупкий мост
        { x: 1675, y: 530, w: 130, h: 24, type: "crumble", respawnTime: 2.6 },
        // P7: чекпоинт #1
        { x: 1880, y: 510, w: 340, h: 290, type: "solid" },
        // P8: Верхний паровой мост
        { x: 2310, y: 450, w: 290, h: 30, type: "solid" },
        // P9: Нижний коллектор (Осколок #2 + поршень наверх)
        { x: 2290, y: 650, w: 330, h: 150, type: "solid" },
        // P10: Плавильный двор (шипы, жук #4, поршень)
        { x: 2690, y: 490, w: 460, h: 310, type: "solid" },
        // P11: Верхний склад шестерён (Осколок #3)
        { x: 3200, y: 276, w: 170, h: 18, type: "oneway" },
        // P12: Средний переходной мостик
        { x: 3250, y: 460, w: 160, h: 20, type: "oneway" },
        // P13: Предпортальный уступ
        { x: 3470, y: 520, w: 180, h: 280, type: "solid" },
        // P14: Площадь Тесла-портала
        { x: 3720, y: 460, w: 280, h: 340, type: "solid" },
      ],
      springs: [
        { x: 2540, y: 650, power: 860 },
        { x: 3090, y: 490, power: 860 },
      ],
      spikes: [
        { x: 2860, y: 490, count: 2 },
      ],
      checkpoints: [
        { x: 1980, y: 510 },
      ],
      coins: [
        ...cogLine(200, 538, 4, 42),
        ...cogArc(530, 645, 515, 50, 3),
        ...cogLine(965, 428, 4, 40),
        ...cogLine(1295, 378, 4, 42),
        ...cogArc(1595, 1715, 480, 48, 3),
        ...cogLine(2065, 468, 3, 42),
        ...cogArc(2210, 2345, 445, 52, 3),
        ...cogLine(2335, 608, 3, 40),
        ...cogArc(2595, 2720, 425, 48, 3),
        ...cogArc(2830, 2945, 425, 58, 4),
        ...cogLine(3278, 418, 3, 42),
        ...cogArc(3395, 3510, 445, 46, 3),
        ...cogArc(3635, 3765, 455, 56, 4),
      ],
      gems: [
        { x: 1548, y: 286 },
        { x: 2430, y: 604 },
        { x: 3285, y: 230 },
      ],
      enemies: [
        { type: "beetle", x: 740, y: 520, minX: 645, maxX: 855, speed: 68 },
        { type: "beetle", x: 1380, y: 530, minX: 1200, maxX: 1570, speed: 74 },
        { type: "beetle", x: 2440, y: 450, minX: 2335, maxX: 2575, speed: 64 },
        { type: "beetle", x: 2770, y: 490, minX: 2710, maxX: 2840, speed: 58 },
        { type: "beetle", x: 3550, y: 520, minX: 3490, maxX: 3630, speed: 62 },
      ],
      decorations: [
        { type: "sign", x: 165, y: 580, text: "→" },
        { type: "stack", x: 48, y: 580, h: 128 },
        { type: "crate", x: 118, y: 580, scale: 1.0 },
        { type: "lantern", x: 390, y: 580 },
        { type: "pipe", x: 490, y: 580, h: 66 },
        { type: "lantern", x: 665, y: 520 },
        { type: "crate", x: 845, y: 520, scale: 0.9 },
        { type: "stack", x: 1205, y: 530, h: 110 },
        { type: "lantern", x: 1545, y: 530 },
        { type: "crate", x: 1925, y: 510, scale: 1.05 },
        { type: "lantern", x: 2175, y: 510 },
        { type: "pipe", x: 2350, y: 450, h: 58 },
        { type: "lantern", x: 2330, y: 650 },
        { type: "stack", x: 2735, y: 490, h: 98 },
        { type: "lantern", x: 3005, y: 490 },
        { type: "lantern", x: 3505, y: 520 },
        { type: "stack", x: 3755, y: 460, h: 116 },
        { type: "lantern", x: 3948, y: 460 },
      ],
    },

    // Сектор 2: Стеклянный Акведук
    {
      id: 1,
      number: 2,
      code: "SEC-02",
      name: "Стеклянный Акведук",
      subtitle: "Ливневые арки, хрупкие мосты и латунные дроны",
      theme: "aqueduct",
      worldWidth: 4680,
      worldHeight: 780,
      spawn: { x: 74, y: 500 },
      goal: { x: 4500, y: 410 },
      platforms: [
        // P0: Шлюзовая башня старта
        { x: 0, y: 540, w: 460, h: 260, type: "solid" },
        // P1–P2: Стеклянные пролёты над каналом
        { x: 540, y: 540, w: 128, h: 24, type: "crumble", respawnTime: 2.4 },
        { x: 748, y: 500, w: 128, h: 24, type: "crumble", respawnTime: 2.4 },
        // P3: Опора акведука A
        { x: 960, y: 470, w: 400, h: 330, type: "solid" },
        // P4: Рельсовая вагонетка (горизонтальная)
        {
          x: 1440, y: 470, w: 116, h: 24, type: "moving",
          dx: 210, dy: 0, speed: 1.4, phase: 0,
        },
        // P5: Площадь чекпоинта #1 + поршень к арке
        { x: 1850, y: 440, w: 390, h: 360, type: "solid" },
        // P6: Верхняя стеклянная арка (Осколок #1)
        { x: 1950, y: 268, w: 190, h: 18, type: "oneway" },
        // P7–P8: Каскад хрупких мостов
        { x: 2335, y: 480, w: 130, h: 24, type: "crumble", respawnTime: 2.5 },
        { x: 2565, y: 530, w: 130, h: 24, type: "crumble", respawnTime: 2.5 },
        // P9: Центральный резервуар
        { x: 2785, y: 520, w: 360, h: 280, type: "solid" },
        // P10: Вертикальный рельсовый лифт
        {
          x: 3225, y: 540, w: 112, h: 24, type: "moving",
          dx: 0, dy: -210, speed: 1.2, phase: 0.3,
        },
        // P11: Нижняя шлюзовая камера (Осколок #2 + поршень)
        { x: 3400, y: 590, w: 220, h: 210, type: "solid" },
        // P12: Верхний ярус (Чекпоинт #2)
        { x: 3415, y: 340, w: 360, h: 30, type: "solid" },
        // P13: Стеклянный пролёт 3
        { x: 3865, y: 350, w: 124, h: 24, type: "crumble", respawnTime: 2.3 },
        // P14: Высокий навес (Осколок #3)
        { x: 4005, y: 255, w: 130, h: 18, type: "oneway" },
        // P15: Стеклянный пролёт 4
        { x: 4075, y: 390, w: 124, h: 24, type: "crumble", respawnTime: 2.3 },
        // P16: Финальный шлюз с Тесла-порталом
        { x: 4285, y: 410, w: 395, h: 390, type: "solid" },
      ],
      springs: [
        { x: 2175, y: 440, power: 860 },
        { x: 3575, y: 590, power: 860 },
      ],
      spikes: [
        { x: 1135, y: 470, count: 2 },
        { x: 2945, y: 520, count: 2 },
      ],
      checkpoints: [
        { x: 1940, y: 440 },
        { x: 3520, y: 340 },
      ],
      coins: [
        ...cogLine(185, 498, 4, 42),
        ...cogArc(460, 565, 490, 48, 3),
        ...cogArc(668, 785, 470, 48, 3),
        ...cogArc(1110, 1225, 405, 56, 4),
        ...cogLine(1485, 416, 4, 48),
        ...cogLine(1985, 226, 3, 42),
        ...cogArc(2245, 2365, 415, 48, 3),
        ...cogArc(2465, 2595, 455, 50, 3),
        ...cogArc(2920, 3035, 455, 56, 4),
        ...cogLine(3281, 470, 1, 0),
        ...cogLine(3281, 415, 1, 0),
        ...cogLine(3281, 360, 1, 0),
        ...cogLine(3610, 298, 3, 40),
        ...cogArc(3780, 3900, 305, 44, 3),
        ...cogArc(4195, 4320, 345, 48, 3),
      ],
      gems: [
        { x: 2045, y: 222 },
        { x: 3478, y: 542 },
        { x: 4070, y: 208 },
      ],
      enemies: [
        { type: "beetle", x: 1030, y: 470, minX: 980, maxX: 1110, speed: 66 },
        { type: "beetle", x: 1275, y: 470, minX: 1215, maxX: 1338, speed: 66 },
        { type: "drone", x: 1620, y: 340, minX: 1480, maxX: 1790, speed: 92, bobAmp: 22 },
        { type: "drone", x: 2510, y: 390, minX: 2370, maxX: 2680, speed: 98, bobAmp: 24 },
        { type: "beetle", x: 2860, y: 520, minX: 2805, maxX: 2925, speed: 62 },
        { type: "beetle", x: 3440, y: 590, minX: 3418, maxX: 3538, speed: 62 },
        { type: "drone", x: 3990, y: 295, minX: 3860, maxX: 4160, speed: 106, bobAmp: 20 },
      ],
      decorations: [
        { type: "arch", x: 95, y: 540, h: 112 },
        { type: "lantern", x: 420, y: 540 },
        { type: "pipe", x: 1005, y: 470, h: 64 },
        { type: "lantern", x: 1320, y: 470 },
        { type: "arch", x: 1885, y: 440, h: 118 },
        { type: "lantern", x: 2115, y: 440 },
        { type: "crate", x: 2820, y: 520, scale: 0.95 },
        { type: "lantern", x: 3110, y: 520 },
        { type: "pipe", x: 3445, y: 340, h: 52 },
        { type: "lantern", x: 3735, y: 340 },
        { type: "arch", x: 4335, y: 410, h: 120 },
        { type: "lantern", x: 4410, y: 410 },
        { type: "lantern", x: 4595, y: 410 },
      ],
    },

    // Сектор 3: Башня Часовщика
    {
      id: 2,
      number: 3,
      code: "SEC-03",
      name: "Башня Часовщика",
      subtitle: "Ночной механизм, паровые тараны и маяк вершины",
      theme: "clocktower",
      worldWidth: 5120,
      worldHeight: 840,
      spawn: { x: 74, y: 580 },
      goal: { x: 4960, y: 230 },
      platforms: [
        // P0: Входной балкон башни
        { x: 0, y: 620, w: 430, h: 260, type: "solid" },
        // P1: Площадка первого тарана
        { x: 530, y: 580, w: 430, h: 300, type: "solid" },
        // P2: Латунная галерея над тараном
        { x: 655, y: 460, w: 180, h: 18, type: "oneway" },
        // P3: Горизонтальный лифт
        {
          x: 1045, y: 540, w: 112, h: 24, type: "moving",
          dx: 185, dy: 0, speed: 1.5, phase: 0,
        },
        // P4: Двор поршня и печных шипов
        { x: 1430, y: 510, w: 320, h: 370, type: "solid" },
        // P5: Тайная ниша часовщика (Осколок #1)
        { x: 1475, y: 295, w: 130, h: 18, type: "oneway" },
        // P6: Верхний часовой ярус (Чекпоинт #1)
        { x: 1835, y: 330, w: 350, h: 32, type: "solid" },
        // P7–P8: Хрупкий сланцевый спуск
        { x: 2275, y: 365, w: 120, h: 24, type: "crumble", respawnTime: 2.3 },
        { x: 2485, y: 415, w: 120, h: 24, type: "crumble", respawnTime: 2.3 },
        // P9: Зал маятника (Таран #2 + шипы)
        { x: 2700, y: 470, w: 520, h: 410, type: "solid" },
        // P10: Подвесной мостик над залом
        { x: 2855, y: 345, w: 210, h: 18, type: "oneway" },
        // P11: Высокий вертикальный часовой лифт
        {
          x: 3305, y: 600, w: 112, h: 24, type: "moving",
          dx: 0, dy: -250, speed: 1.28, phase: 0.2,
        },
        // P12: Нижнее хранилище (Осколок #2 + поршень)
        { x: 3490, y: 630, w: 215, h: 250, type: "solid" },
        // P13: Верхний зал шестерён (Чекпоинт #2)
        { x: 3495, y: 350, w: 315, h: 30, type: "solid" },
        // P14: Подвесная вагонетка у шпилей
        {
          x: 3890, y: 350, w: 110, h: 24, type: "moving",
          dx: 170, dy: 0, speed: 1.6, phase: 0.5,
        },
        // P15: Хрупкий мост перед подъёмной башней
        { x: 4255, y: 330, w: 112, h: 24, type: "crumble", respawnTime: 2.3 },
        // P16: Финальная поршневая башня (Осколок #3 над ней)
        { x: 4450, y: 410, w: 115, h: 470, type: "solid" },
        // P17: Вершина Башни Часовщика (Таран #3 + Тесла-портал)
        { x: 4640, y: 230, w: 480, h: 650, type: "solid" },
      ],
      springs: [
        { x: 1695, y: 510, power: 880 },
        { x: 3660, y: 630, power: 900 },
        { x: 4507, y: 410, power: 900 },
      ],
      spikes: [
        { x: 1525, y: 510, count: 2 },
        { x: 2745, y: 470, count: 2 },
      ],
      checkpoints: [
        { x: 1920, y: 330 },
        { x: 3580, y: 350 },
      ],
      coins: [
        ...cogLine(175, 578, 4, 42),
        ...cogArc(425, 555, 545, 50, 3),
        ...cogLine(685, 418, 4, 40),
        ...cogLine(1085, 486, 4, 46),
        ...cogArc(1500, 1615, 445, 56, 4),
        ...cogLine(1995, 288, 4, 42),
        ...cogArc(2185, 2305, 310, 44, 3),
        ...cogArc(2395, 2515, 345, 44, 3),
        ...cogLine(2880, 304, 5, 38),
        ...cogLine(3361, 520, 1, 0),
        ...cogLine(3361, 450, 1, 0),
        ...cogLine(3361, 380, 1, 0),
        ...cogLine(3650, 308, 3, 40),
        ...cogLine(3935, 296, 4, 46),
        ...cogArc(4535, 4665, 195, 50, 3),
        ...cogLine(4720, 188, 4, 42),
      ],
      gems: [
        { x: 1540, y: 248 },
        { x: 3580, y: 584 },
        { x: 4507, y: 178 },
      ],
      enemies: [
        { type: "ram", x: 740, y: 580, minX: 560, maxX: 930, speed: 78, chargeSpeed: 300 },
        { type: "drone", x: 1210, y: 400, minX: 1060, maxX: 1370, speed: 105, bobAmp: 24 },
        { type: "beetle", x: 2060, y: 330, minX: 1985, maxX: 2158, speed: 76 },
        { type: "drone", x: 2425, y: 290, minX: 2295, maxX: 2575, speed: 112, bobAmp: 22 },
        { type: "ram", x: 3010, y: 470, minX: 2825, maxX: 3185, speed: 82, chargeSpeed: 315 },
        { type: "beetle", x: 3545, y: 630, minX: 3510, maxX: 3630, speed: 68 },
        { type: "drone", x: 4020, y: 240, minX: 3885, maxX: 4180, speed: 116, bobAmp: 22 },
        { type: "ram", x: 4760, y: 230, minX: 4665, maxX: 4885, speed: 86, chargeSpeed: 320 },
      ],
      decorations: [
        { type: "clockgear", x: 115, y: 620, scale: 1.0 },
        { type: "lantern", x: 390, y: 620 },
        { type: "stack", x: 565, y: 580, h: 122 },
        { type: "lantern", x: 925, y: 580 },
        { type: "clockgear", x: 1465, y: 510, scale: 0.9 },
        { type: "lantern", x: 1865, y: 330 },
        { type: "pipe", x: 2145, y: 330, h: 64 },
        { type: "lantern", x: 2725, y: 470 },
        { type: "clockgear", x: 3185, y: 470, scale: 1.05 },
        { type: "lantern", x: 3525, y: 630 },
        { type: "lantern", x: 3525, y: 350 },
        { type: "pipe", x: 3775, y: 350, h: 58 },
        { type: "clockgear", x: 4675, y: 230, scale: 1.1 },
        { type: "lantern", x: 4890, y: 230 },
        { type: "lantern", x: 5035, y: 230 },
      ],
    },
  ];

  window.GAME_LEVELS = LEVELS;
})();
