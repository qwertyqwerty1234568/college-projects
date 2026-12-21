using SoundVault.Web.Domain;

namespace SoundVault.Web.Infrastructure;

public class MemoryVaultDatabase : IVaultDatabase, IDisposable
{
    private readonly ReaderWriterLockSlim _rwLock = new(LockRecursionPolicy.NoRecursion);

    private readonly List<InstrumentItem> _instruments = [];
    private readonly List<VaultAccount> _accounts = [];
    private readonly List<ListenerReview> _reviews = [];
    private readonly Dictionary<string, ShoppingBag> _bags = new(StringComparer.Ordinal);
    private readonly List<VaultOrder> _orders = [];
    private readonly List<UserAlert> _alerts = [];
    private readonly List<BookmarkEntry> _bookmarks = [];
    private readonly List<LikeEntry> _likes = [];
    private readonly List<RestockAlert> _restockAlerts = [];
    private readonly Dictionary<string, Dictionary<string, List<int>>> _versusGroups = new(StringComparer.Ordinal);
    private readonly List<SupportDialogEntry> _dialogEntries = [];

    private readonly List<PromoVoucher> _vouchers =
    [
        new PromoVoucher
        {
            Code = "VINYL10",
            Caption = "Скидка 10% на любой заказ от 4 000 ₽",
            PercentOff = 10,
            MinimumSpend = 4000m
        },
        new PromoVoucher
        {
            Code = "STUDIO15",
            Caption = "Скидка 15% на студийное оборудование от 45 000 ₽",
            PercentOff = 15,
            MinimumSpend = 45000m
        },
        new PromoVoucher
        {
            Code = "FREEDELIVERY",
            Caption = "Бесплатная курьерская доставка без минимальной суммы",
            PercentOff = 0,
            GrantsFreeDelivery = true,
            MinimumSpend = 0m
        }
    ];

    private int _orderSequence = 4100;

    public MemoryVaultDatabase()
    {
        PopulateInitialCatalog();
    }

    public void Dispose() => _rwLock.Dispose();

    private void PopulateInitialCatalog()
    {
        var director = new VaultAccount
        {
            AccountId = "acc-director-01",
            Email = "director@soundvault.local",
            PasswordDigest = CredentialHasher.ComputeDigest("VaultAdmin26!"),
            DisplayName = "Чертовских Максим",
            PhoneNumber = "+7 (999) 111-22-01",
            AccessRole = VaultRoles.Director,
            RegisteredAt = DateTime.UtcNow.AddMonths(-8)
        };

        var curator = new VaultAccount
        {
            AccountId = "acc-curator-01",
            Email = "curator@soundvault.local",
            PasswordDigest = CredentialHasher.ComputeDigest("VaultMod26!"),
            DisplayName = "Алина Соколова",
            PhoneNumber = "+7 (999) 111-22-02",
            AccessRole = VaultRoles.Curator,
            RegisteredAt = DateTime.UtcNow.AddMonths(-5)
        };

        var member = new VaultAccount
        {
            AccountId = "acc-member-01",
            Email = "listener@soundvault.local",
            PasswordDigest = CredentialHasher.ComputeDigest("VaultUser26!"),
            DisplayName = "Максим Зайцев",
            PhoneNumber = "+7 (999) 543-21-09",
            AccessRole = VaultRoles.Member,
            RegisteredAt = DateTime.UtcNow.AddMonths(-2)
        };

        _accounts.AddRange([director, curator, member]);

        _instruments.AddRange([
            new InstrumentItem
            {
                Id = 1,
                Title = "Fender American Vintage II 1961 Stratocaster 3-Color Sunburst",
                Maker = "Fender",
                Section = "Электрогитары и бас",
                GearType = "Электрогитары",
                UsageContext = "Студия и сцена",
                OriginCountry = "США",
                ReleaseYear = 2022,
                WarrantyMonths = 24,
                Tags = ["Винтаж", "Синглы", "Нитролак", "Тремоло"],
                Summary = "Ольха в нитролаке, накладка Slab Board 7.25\" и три сингла Pure Vintage '61.",
                EditorialNotes = "Стратокастер образца 1961 года из серии American Vintage II. Нитроцеллюлозный лак на ольховой деке, кленовый гриф с профилем 1961 C, палисандровая накладка радиусом 7.25\" и гнутые стальные сёдла тремоло.",
                BasePrice = 269000m,
                StockUnits = 5,
                ArtworkPath = "/assets/gear/fender-strat-61.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Корпус"] = "Ольха, глянцевый нитроцеллюлозный лак (3-Color Sunburst)",
                    ["Гриф и накладка"] = "Клён 1961 C, накладка палисандр Slab Board 7.25\"",
                    ["Звукосниматели"] = "3x Pure Vintage '61 Single-Coil (SSS)",
                    ["Бридж"] = "Pure Vintage Synchronized Tremolo с гнутыми сёдлами",
                    ["Мензура / Лады"] = "25.5\" (648 мм), 21 лад Vintage Tall",
                    ["Комплектация"] = "Жёсткий твидовый кейс Brown Tolex и сертификат"
                }
            },
            new InstrumentItem
            {
                Id = 2,
                Title = "Gibson Les Paul Standard '50s Goldtop",
                Maker = "Gibson",
                Section = "Электрогитары и бас",
                GearType = "Электрогитары",
                UsageContext = "Студия и сцена",
                OriginCountry = "США",
                ReleaseYear = 2023,
                WarrantyMonths = 24,
                Tags = ["Винтаж", "Хамбакеры", "Нитролак"],
                Summary = "Махагони с кленовым топом без полостей, хамбакеры Burstbucker 1/2, гриф '50s.",
                EditorialNotes = "Les Paul с цельной декой из махагони без полостей, ручной распайкой потенциометров CTS и конденсаторами Orange Drop. Хамбакеры Burstbucker 1 и 2 с магнитами Alnico II дают плотную середину и длинный сустейн.",
                BasePrice = 319000m,
                StockUnits = 4,
                ArtworkPath = "/assets/gear/gibson-les-paul-gold.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Корпус"] = "Махагони с кленовым топом, без полостей (Goldtop)",
                    ["Гриф и накладка"] = "Махагони Vintage '50s, палисандр 12\", инкрустация трапециями",
                    ["Звукосниматели"] = "2x Burstbucker 1 / 2 Alnico II (HH), потенциометры CTS",
                    ["Бридж"] = "ABR-1 Tune-O-Matic и алюминиевый Stop Bar",
                    ["Мензура / Лады"] = "24.75\" (628 мм), 22 лада Medium Jumbo",
                    ["Комплектация"] = "Жёсткий коричневый кейс Gibson и набор ключей"
                }
            },
            new InstrumentItem
            {
                Id = 3,
                Title = "Teenage Engineering OP-1 Field Portable Workstation",
                Maker = "Teenage Engineering",
                Section = "Синтезаторы и клавишные",
                GearType = "Синтезаторы",
                UsageContext = "Портатив",
                OriginCountry = "Швеция",
                ReleaseYear = 2022,
                WarrantyMonths = 24,
                Tags = ["Цифра / DSP", "Портативный", "USB-C", "Сэмплинг"],
                Summary = "Алюминиевый корпус, тракт 32-bit, 12 движков синтеза и 4-трековый рекордер.",
                EditorialNotes = "Портативная рабочая станция в фрезерованном алюминиевом корпусе с 32-битным стереотрактом. На борту 12 движков синтеза, сэмплер, ревербератор Mother, 4-дорожечный магнитофон и аккумулятор до 16 часов работы.",
                BasePrice = 239000m,
                StockUnits = 3,
                ArtworkPath = "/assets/gear/te-op1-field.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Архитектура / Полифония"] = "Цифровая 32-bit float рабочая станция, до 8 голосов",
                    ["Осцилляторы и синтез"] = "12 движков (Dimension, FM, String, Pulse и др.) + сэмплер",
                    ["Клавиатура"] = "32 низкопрофильные мини-клавиши, гироскоп",
                    ["Фильтр и эффекты"] = "Многорежимный фильтр + стереоревербератор Mother, дилей, 4-трековый тейп",
                    ["Секвенсор"] = "6 встроенных секвенсоров (Endless, Finger, Pattern, Tombola и др.)",
                    ["Коммутация и питание"] = "USB-C Audio/MIDI, Bluetooth MIDI, 3.5 мм, батарея до 16 ч"
                }
            },
            new InstrumentItem
            {
                Id = 4,
                Title = "Moog Subsequent 37 Analog Paraphonic Synthesizer",
                Maker = "Moog",
                Section = "Синтезаторы и клавишные",
                GearType = "Синтезаторы",
                UsageContext = "Студия и сцена",
                OriginCountry = "США",
                ReleaseYear = 2017,
                WarrantyMonths = 24,
                Tags = ["Аналоговый", "Винтаж", "MIDI"],
                Summary = "Двухголосный аналоговый синт, лестничный фильтр с Multidrive, 40 ручек.",
                EditorialNotes = "Аналоговый парафонический синтезатор для басов, лидов и секвенций. Все 40 основных регуляторов и переключателей выведены прямо на лицевую панель, без необходимости искать параметры в меню.",
                BasePrice = 199000m,
                StockUnits = 0,
                ArtworkPath = "/assets/gear/moog-sub37.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Архитектура / Полифония"] = "100% аналоговый тракт, моно / 2-голосный Duo Mode",
                    ["Осцилляторы и синтез"] = "2 аналоговых VCO + 1 Sub-осциллятор + генератор шума",
                    ["Клавиатура"] = "37 полувзвешенных клавиш с Aftertouch",
                    ["Фильтр и эффекты"] = "Moog Ladder Filter (6/12/18/24 дБ/окт) + аналоговый Multidrive",
                    ["Секвенсор"] = "64-шаговый программируемый секвенсор и арпеджиатор",
                    ["Коммутация и питание"] = "Audio In/Out 6.3 мм, CV/Gate, MIDI DIN + USB, сеть 220В"
                }
            },
            new InstrumentItem
            {
                Id = 5,
                Title = "Korg Minilogue XD Polyphonic Hybrid Synth",
                Maker = "Korg",
                Section = "Синтезаторы и клавишные",
                GearType = "Синтезаторы",
                UsageContext = "Студия и сцена",
                OriginCountry = "Япония",
                ReleaseYear = 2019,
                WarrantyMonths = 24,
                Tags = ["Аналоговый", "Цифра / DSP", "MIDI"],
                Summary = "4 аналоговых голоса, цифровой Multi Engine, осциллограф OLED и секвенсор.",
                EditorialNotes = "Четырёхголосный гибридный синтезатор: два аналоговых осциллятора и фильтр дополнены цифровым движком Multi Engine с поддержкой пользовательских алгоритмов logueSDK и 32-битным стереоблоком эффектов.",
                BasePrice = 74900m,
                StockUnits = 7,
                ArtworkPath = "/assets/gear/korg-minilogue-xd.svg",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Архитектура / Полифония"] = "Гибридная (аналог + DSP), 4-голосная полифония",
                    ["Осцилляторы и синтез"] = "2 аналоговых VCO + цифровой Multi Engine (FM, Wavetable, User)",
                    ["Клавиатура"] = "37 клавиш Slim Key с чувствительностью к скорости нажатия",
                    ["Фильтр и эффекты"] = "2-полюсный аналоговый фильтр + 32-bit стерео DSP (Reverb, Delay, Mod)",
                    ["Секвенсор"] = "16-шаговый полифонический с записью 4 дорожек автоматизации",
                    ["Коммутация и питание"] = "Стереовыход 6.3 мм, Sync In/Out, MIDI DIN + USB, БП 9В"
                }
            },
            new InstrumentItem
            {
                Id = 6,
                Title = "Genelec 8030C Studio Monitor (Пара, Raw Aluminium)",
                Maker = "Genelec",
                Section = "Студийные мониторы и аудио",
                GearType = "Студийные мониторы",
                UsageContext = "Студия",
                OriginCountry = "Финляндия",
                ReleaseYear = 2020,
                WarrantyMonths = 36,
                Tags = ["Стереопара", "XLR", "Ближнее поле"],
                Summary = "Активные мониторы ближнего поля, волновод DCW, корпус MDE и АЧХ 47 Гц–25 кГц.",
                EditorialNotes = "Активная двухполосная пара для мастеринга и сведения в малых и средних контрольных комнатах. Литой корпус MDE без острых граней снижает дифракцию, а схема ISS переводит мониторы в спящий режим без сигнала.",
                BasePrice = 169000m,
                StockUnits = 4,
                ArtworkPath = "/assets/gear/genelec-8030c.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Динамики и мощность"] = "НЧ 5\" (50 Вт D) + ВЧ 3/4\" металл. купол (50 Вт D), итого 100 Вт/шт",
                    ["Частотный диапазон"] = "47 Гц – 25 кГц (-6 дБ), линейность ±2.0 дБ",
                    ["Макс. SPL"] = "104 дБ (пиковое на 1 м)",
                    ["Корпус и акустика"] = "Литой алюминий MDE, волновод DCW, тыловой фазоинвертор",
                    ["Входы и коррекция"] = "Балансный XLR, DIP-коррекция помещения (-4/-2/-6 дБ)",
                    ["Комплектация"] = "Пара мониторов (2 шт.), подставки Iso-Pod, кабели питания"
                }
            },
            new InstrumentItem
            {
                Id = 7,
                Title = "Universal Audio Apollo Twin X Duo Heritage Edition",
                Maker = "Universal Audio",
                Section = "Студийные мониторы и аудио",
                GearType = "Аудиоинтерфейсы",
                UsageContext = "Студия",
                OriginCountry = "США",
                ReleaseYear = 2021,
                WarrantyMonths = 24,
                Tags = ["USB-C / Thunderbolt", "Цифра / DSP", "XLR", "Для вокала"],
                Summary = "Thunderbolt 3 интерфейс 10×6, конвертеры 24/192, 2 преампа Unison и DSP Duo.",
                EditorialNotes = "Настольный аудиоинтерфейс с двумя преампами Unison для записи с эмуляциями предусилителей Neve, API и Manley без слышимой задержки. В комплект Heritage Edition включены плагины Teletronix LA-2A, 1176 и Pultec EQP-1A.",
                BasePrice = 129000m,
                StockUnits = 6,
                ArtworkPath = "/assets/gear/ua-apollo-twin.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Интерфейс и каналы"] = "Thunderbolt 3, 10 входов × 6 выходов (вкл. ADAT)",
                    ["Конвертация (АЦП/ЦАП)"] = "24 бит / 192 кГц, динамический диапазон 127 дБ",
                    ["Предусилители"] = "2x Unison Mic/Line + Hi-Z JFET на передней панели (+48В)",
                    ["DSP и мониторинг"] = "2 ядра SHARC UAD-2 Duo, встроенный Talkback, Alt/Dim/Mono",
                    ["Питание и совместимость"] = "Внешний БП 12В, macOS и Windows 10/11 (Thunderbolt)"
                }
            },
            new InstrumentItem
            {
                Id = 8,
                Title = "Audio-Technica ATH-M50x Мониторные наушники Olive/Black",
                Maker = "Audio-Technica",
                Section = "Студийные мониторы и аудио",
                GearType = "Наушники",
                UsageContext = "Студия и портатив",
                OriginCountry = "Япония",
                ReleaseYear = 2014,
                WarrantyMonths = 24,
                Tags = ["Закрытые", "Складные", "Для вокала"],
                Summary = "Закрытые наушники с 45-мм драйверами, чашками на 90° и 3 съёмными кабелями.",
                EditorialNotes = "Закрытая конструкция с плотными амбушюрами не пропускает метроном в микрофон при записи вокала, а 45-мм драйверы с катушками CCAW точно передают низкие частоты и атаку.",
                BasePrice = 19900m,
                StockUnits = 2,
                ArtworkPath = "/assets/gear/ath-m50x.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип конструкции"] = "Закрытые полноразмерные, складные, поворот чашек 90°",
                    ["Драйверы"] = "45 мм динамические, неодимовые магниты, катушка CCAW",
                    ["Импеданс"] = "38 Ом (легко раскачиваются ноутбуком и интерфейсом)",
                    ["Диапазон частот"] = "15 – 28 000 Гц",
                    ["Чувствительность"] = "99 дБ",
                    ["Кабель и вес"] = "3 съёмных кабеля (1.2 м, 3 м, витой) + 6.3 мм; вес 285 г"
                }
            },
            new InstrumentItem
            {
                Id = 9,
                Title = "Pro-Ject Debut Carbon EVO Satin Walnut",
                Maker = "Pro-Ject",
                Section = "Виниловые проигрыватели и пластинки",
                GearType = "Виниловые проигрыватели",
                UsageContext = "Дом / Hi-Fi",
                OriginCountry = "Австрия",
                ReleaseYear = 2021,
                WarrantyMonths = 24,
                Tags = ["Пассиковый привод", "Hi-Fi", "Без фонокорректора"],
                Summary = "Карбоновый тонарм 8.6\", Ortofon 2M Red, диск 1.7 кг с TPE и 33/45/78 об/мин.",
                EditorialNotes = "Австрийский проигрыватель в шпоне ореха. Развязанный подвес мотора гасит вибрации шасси, а тяжёлый стальной диск с демпферным кольцом TPE стабилизирует вращение на 33, 45 и 78 об/мин.",
                BasePrice = 69900m,
                StockUnits = 4,
                ArtworkPath = "/assets/gear/project-carbon-evo.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Привод и скорости"] = "Пассиковый, электронное переключение 33 / 45 / 78 об/мин",
                    ["Тонарм"] = "Цельный карбоновый 8.6\" с сапфировыми подшипниками",
                    ["Картридж"] = "MM-головка Ortofon 2M Red (эллиптический алмаз)",
                    ["Опорный диск"] = "1.7 кг стальной штампованный с демпфером TPE",
                    ["Фонокорректор / Выходы"] = "Внешний фонокорректор требуется, RCA с позолотой",
                    ["Шасси и вес"] = "МДФ (шпон ореха), 3 виброопоры; вес 5.6 кг"
                }
            },
            new InstrumentItem
            {
                Id = 10,
                Title = "Miles Davis — Kind of Blue (UHQR 200g Analogue Productions Vinyl)",
                Maker = "Analogue Productions",
                Section = "Виниловые проигрыватели и пластинки",
                GearType = "Виниловые пластинки",
                UsageContext = "Дом / Hi-Fi",
                OriginCountry = "США",
                ReleaseYear = 2024,
                WarrantyMonths = 12,
                Tags = ["Аналоговый", "Hi-Fi", "Коллекционный", "Джаз"],
                Summary = "Переиздание на прозрачном 200-граммовом виниле Clarity Vinyl с мастер-ленты.",
                EditorialNotes = "Издание Ultra High Quality Record, отпечатанное вручную на заводе QRP на прозрачном 200-граммовом виниле без красителей. Полностью аналоговый мастеринг Берни Грундмана с 3-дорожечной мастер-ленты.",
                BasePrice = 16900m,
                StockUnits = 2,
                ArtworkPath = "/assets/gear/vinyl-kind-of-blue.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Формат и вес"] = "1×LP 12\", 200 г Clarity Vinyl (прозрачный аудиофильский)",
                    ["Скорость вращения"] = "33 1/3 об/мин",
                    ["Мастеринг"] = "AAA полностью аналоговый с 3-дорожечной мастер-ленты (Bernie Grundman)",
                    ["Лейбл и год"] = "Analogue Productions / Columbia (1959 / 2024 Reissue)",
                    ["Издание и упаковка"] = "Коллекционный бокс UHQR с буклетом, нумерованный тираж"
                }
            },
            new InstrumentItem
            {
                Id = 11,
                Title = "Shure SM7B Динамический студийный микрофон",
                Maker = "Shure",
                Section = "Микрофоны и педали эффектов",
                GearType = "Микрофоны",
                UsageContext = "Студия",
                OriginCountry = "США",
                ReleaseYear = 2018,
                WarrantyMonths = 24,
                Tags = ["XLR", "Для вокала", "Динамический"],
                Summary = "Кардиоидный вокальный и вещательный микрофон с виброподвесом и экраном.",
                EditorialNotes = "Динамический микрофон для студии и эфира. Внутренний экран отсекает наводки от мониторов, а два переключателя на корпусе позволяют включить спад низких частот или подъём середины.",
                BasePrice = 49900m,
                StockUnits = 9,
                ArtworkPath = "/assets/gear/shure-sm7b.png",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Тип капсюля"] = "Динамический с подвижной катушкой (без фантомного питания)",
                    ["Диаграмма направленности"] = "Кардиоида",
                    ["Частотный диапазон"] = "50 – 20 000 Гц (переключатели Bass Rolloff / Presence Boost)",
                    ["Импеданс / Шум"] = "150 Ом, чувствительность -59 дБВ/Па",
                    ["Макс. SPL"] = "> 180 дБ (устойчив к экстремальной громкости)",
                    ["Комплектация"] = "Встроенный виброподвес, поп-фильтр A7WS, крепление на стойку"
                }
            },
            new InstrumentItem
            {
                Id = 12,
                Title = "Neumann TLM 103 Studio Set Конденсаторный микрофон",
                Maker = "Neumann",
                Section = "Микрофоны и педали эффектов",
                GearType = "Микрофоны",
                UsageContext = "Студия",
                OriginCountry = "Германия",
                ReleaseYear = 2022,
                WarrantyMonths = 24,
                Tags = ["XLR", "Для вокала", "Конденсаторный"],
                Summary = "Большемембранный конденсаторный микрофон с капсюлем K 103 и подвесом EA 1.",
                EditorialNotes = "Конденсаторный микрофон с капсюлем на базе U 87 для вокала, акустической гитары, струнных и дикторской записи. Бестрансформаторный тракт даёт собственный шум 7 дБ-А и держит давление до 138 дБ.",
                BasePrice = 145000m,
                StockUnits = 3,
                ArtworkPath = "/assets/gear/neumann-tlm103.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип капсюля"] = "Конденсаторный с большой диафрагмой (требуется +48В)",
                    ["Диаграмма направленности"] = "Кардиоида",
                    ["Частотный диапазон"] = "20 – 20 000 Гц",
                    ["Импеданс / Шум"] = "50 Ом, собственный шум 7 дБ-А, чувствительность 23 мВ/Па",
                    ["Макс. SPL"] = "138 дБ при КНИ < 0.5%",
                    ["Комплектация"] = "Микрофон TLM 103, эластичный паук EA 1, деревянный кейс"
                }
            },
            new InstrumentItem
            {
                Id = 13,
                Title = "Strymon BigSky MX Dual-Engine Reverb Pedal",
                Maker = "Strymon",
                Section = "Микрофоны и педали эффектов",
                GearType = "Педали эффектов",
                UsageContext = "Студия и сцена",
                OriginCountry = "США",
                ReleaseYear = 2024,
                WarrantyMonths = 24,
                Tags = ["Цифра / DSP", "USB-C", "MIDI", "Стерео"],
                Summary = "Двухпроцессорная стереопедаль реверберации с поддержкой IR и 12 алгоритмами.",
                EditorialNotes = "Стереоревербератор для гитар и синтезаторов на процессоре ARM 800 МГц. Запускает два алгоритма одновременно последовательно или параллельно и загружает импульсные отклики IR длиной до 10 секунд.",
                BasePrice = 79900m,
                StockUnits = 4,
                ArtworkPath = "/assets/gear/strymon-bigsky-mx.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип эффекта и алгоритмы"] = "Двойной ревербератор, 12 алгоритмов (Impulse, Cloud, Shimmer и др.)",
                    ["Конвертация / DSP"] = "32-bit/96 kHz, ARM 800 МГц, аналоговый сухой путь Class A JFET",
                    ["Режимы и пресеты"] = "Serial / Parallel / Split, загрузка IR до 10 с, 300 пресетов",
                    ["Коммутация"] = "Стерео вход/выход, MIDI DIN + TRS, USB-C, вход экспрессии",
                    ["Питание"] = "9V DC (центр-минус), 500 мА"
                }
            },
            new InstrumentItem
            {
                Id = 14,
                Title = "Adam Audio T7V Студийный монитор (1 шт., Black)",
                Maker = "Adam Audio",
                Section = "Студийные мониторы и аудио",
                GearType = "Студийные мониторы",
                UsageContext = "Студия",
                OriginCountry = "Германия",
                ReleaseYear = 2018,
                WarrantyMonths = 60,
                Tags = ["XLR", "Ближнее поле"],
                Summary = "Ленточный твитер U-ART с волноводом HPS, 7\" вуфер и усиление 70 Вт класса D.",
                EditorialNotes = "Двухполосный монитор с ленточным твитером U-ART (до 25 кГц) и 7-дюймовым полипропиленовым вуфером. На задней панели предусмотрены балансный XLR, RCA и фильтры подстройки комнаты ±2 дБ.",
                BasePrice = 28900m,
                StockUnits = 12,
                ArtworkPath = "/assets/gear/adam-t7v.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Динамики и мощность"] = "НЧ 7\" полипропилен (50 Вт D) + ленточный U-ART 1.9\" (20 Вт D), 70 Вт",
                    ["Частотный диапазон"] = "39 Гц – 25 кГц, кроссовер 2.6 кГц",
                    ["Макс. SPL"] = "110 дБ (пара на 1 м)",
                    ["Корпус и акустика"] = "МДФ со скошенными гранями, волновод HPS, тыловой фазоинвертор",
                    ["Входы и коррекция"] = "Балансный XLR и RCA, ВЧ/НЧ фильтры комнаты (±2 дБ)",
                    ["Комплектация"] = "1 монитор, сетевой кабель, инструкция"
                }
            },
            new InstrumentItem
            {
                Id = 15,
                Title = "Sennheiser HD 650 Открытые референсные наушники",
                Maker = "Sennheiser",
                Section = "Студийные мониторы и аудио",
                GearType = "Наушники",
                UsageContext = "Студия и Hi-Fi",
                OriginCountry = "Ирландия",
                ReleaseYear = 2021,
                WarrantyMonths = 24,
                Tags = ["Открытые", "Hi-Fi", "Для сведения"],
                Summary = "Открытые наушники 300 Ом, подобранные пары капсюлей и велюровые амбушюры.",
                EditorialNotes = "Открытая модель для сведения и длительной работы со звуком. Капсюли отбираются в согласованные пары, лёгкие алюминиевые катушки точно отрабатывают транзиенты, а велюровые амбушюры не давят при долгой посадке.",
                BasePrice = 46900m,
                StockUnits = 6,
                ArtworkPath = "/assets/gear/sennheiser-hd650.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип конструкции"] = "Открытые полноразмерные, велюровые амбушюры",
                    ["Драйверы"] = "38 мм динамические (подобранные пары ±1 дБ), алюм. катушки",
                    ["Импеданс"] = "300 Ом (рекомендуется аудиоинтерфейс или усилитель)",
                    ["Диапазон частот"] = "10 – 41 000 Гц (КНИ < 0.05%)",
                    ["Чувствительность"] = "103 дБ (1 В RMS)",
                    ["Кабель и вес"] = "Съёмный 3 м (OFC медь, 6.3 мм + 3.5 мм); вес 260 г"
                }
            },
            new InstrumentItem
            {
                Id = 16,
                Title = "Fender Tone Master Deluxe Reverb Гитарный комбоусилитель",
                Maker = "Fender",
                Section = "Электрогитары и бас",
                GearType = "Гитарные усилители",
                UsageContext = "Студия и сцена",
                OriginCountry = "США",
                ReleaseYear = 2020,
                WarrantyMonths = 24,
                Tags = ["Цифра / DSP", "Винтаж", "XLR"],
                Summary = "Моделирование схемы 1965 года, динамик Jensen N-12K Neo, аттенюатор 22–0.2 Вт.",
                EditorialNotes = "Цифровая реплика Deluxe Reverb 1965 года в корпусе из сосны весом 10.4 кг — вдвое легче ламповой версии. Шестиступенчатый аттенюатор снижает мощность с 22 до 0.2 Вт для записи и занятий дома.",
                BasePrice = 124900m,
                StockUnits = 4,
                ArtworkPath = "/assets/gear/fender-deluxe-amp.png",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип и мощность"] = "Цифровой (моделирование 22 Вт лампы), выходная мощность 100 Вт",
                    ["Динамик"] = "1×12\" Jensen N-12K с неодимовым магнитом",
                    ["Каналы и эквалайзер"] = "2 канала (Normal, Vibrato), 2-полосный EQ, Bright",
                    ["Эффекты"] = "Конволюционный пружинный ревербератор и оптическое вибрато",
                    ["Выходы и аттенюатор"] = "6-позиционный аттенюатор (22W–0.2W), XLR с 2 IR-кабинетами, Mute",
                    ["Вес"] = "10.4 кг (массив сосны)"
                }
            },
            new InstrumentItem
            {
                Id = 17,
                Title = "Fender Player II Telecaster Butterscotch Blonde",
                Maker = "Fender",
                Section = "Электрогитары и бас",
                GearType = "Электрогитары",
                UsageContext = "Студия и сцена",
                OriginCountry = "Мексика",
                ReleaseYear = 2024,
                WarrantyMonths = 24,
                Tags = ["Синглы", "Фиксированный бридж", "Винтаж"],
                Summary = "Дека из ясеня с камерами, гриф Modern C со скруглёнными краями и синглы Alnico V.",
                EditorialNotes = "Классический Telecaster серии Player II с облегчённым корпусом из ясеня и быстрым грифом Modern C с сатиновым покрытием. Два сингла Alnico V дают звонкую атаку для фанка, инди и кантри-рока.",
                BasePrice = 104900m,
                StockUnits = 8,
                ArtworkPath = "/assets/gear/fender-tele-butterscotch.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Корпус"] = "Ясень с внутренними камерами (Chambered Ash), глянец",
                    ["Гриф и накладка"] = "Клён Modern C, радиус 9.5\", скруглённые края накладки",
                    ["Звукосниматели"] = "2x Player Series Alnico V Tele Single-Coil (SS)",
                    ["Бридж"] = "Фиксированный 6-седловый String-Through-Body со стальными сёдлами",
                    ["Мензура / Лады"] = "25.5\" (648 мм), 22 лада Medium Jumbo",
                    ["Комплектация"] = "Инструмент, ключи анкера и сёдел, чек предпродажной отстройки"
                }
            },
            new InstrumentItem
            {
                Id = 18,
                Title = "Marshall DSL40CR Ламповый гитарный комбоусилитель",
                Maker = "Marshall",
                Section = "Электрогитары и бас",
                GearType = "Гитарные усилители",
                UsageContext = "Сцена и студия",
                OriginCountry = "Великобритания",
                ReleaseYear = 2018,
                WarrantyMonths = 24,
                Tags = ["Ламповый", "MIDI", "С эффектами"],
                Summary = "Полностью ламповый комбо 40/20 Вт на EL34, 12\" Celestion V-Type и 4 режима перегруза.",
                EditorialNotes = "Универсальный ламповый комбоусилитель на четырёх лампах ECC83 и паре EL34. Переключатель мощности 40/20 Вт и выход с эмуляцией кабинета Softube позволяют уверенно играть как на концертной площадке, так и дома.",
                BasePrice = 94900m,
                StockUnits = 2,
                ArtworkPath = "/assets/gear/marshall-dsl40cr.svg",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Тип и мощность"] = "Полностью ламповый (4×ECC83, 2×EL34), 40 Вт / 20 Вт",
                    ["Динамик"] = "1×12\" Celestion V-Type (16 Ом)",
                    ["Каналы и эквалайзер"] = "2 канала (Classic Gain, Ultra Gain — по 2 режима), 3-пол. EQ + Tone Shift",
                    ["Эффекты"] = "Двойной цифровой ревербератор, петля эффектов FX Loop",
                    ["Выходы и аттенюатор"] = "Снижение мощности 40W/20W, эмулированный выход Softube, MIDI In",
                    ["Вес"] = "22.9 кг"
                }
            },
            new InstrumentItem
            {
                Id = 19,
                Title = "Yamaha HS8 Активный студийный монитор (1 шт., Black)",
                Maker = "Yamaha",
                Section = "Студийные мониторы и аудио",
                GearType = "Студийные мониторы",
                UsageContext = "Студия",
                OriginCountry = "Япония",
                ReleaseYear = 2016,
                WarrantyMonths = 24,
                Tags = ["XLR", "Для сведения"],
                Summary = "Легендарный 8-дюймовый вуфер с белым диффузором, 120 Вт би-амп и АЧХ от 38 Гц.",
                EditorialNotes = "Студийный монитор с 8-дюймовым вуфером и честной неокрашенной серединой, позволяющей мгновенно слышать ошибки баланса и глубокий бас от 38 Гц без отдельного сабвуфера.",
                BasePrice = 42900m,
                StockUnits = 10,
                ArtworkPath = "/assets/gear/yamaha-hs8.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Динамики и мощность"] = "НЧ 8\" (75 Вт) + ВЧ 1\" купол (45 Вт), би-амп 120 Вт AB",
                    ["Частотный диапазон"] = "38 Гц – 30 кГц (-10 дБ)",
                    ["Макс. SPL"] = "102 дБ (1 м)",
                    ["Корпус и акустика"] = "МДФ с фазоинвертором, тыловой порт с шумоподавлением",
                    ["Входы и коррекция"] = "Балансные XLR и TRS 6.3 мм, Room Control (-2/-4 дБ) и High Trim",
                    ["Комплектация"] = "1 монитор, сетевой кабель, руководство"
                }
            },
            new InstrumentItem
            {
                Id = 20,
                Title = "Beyerdynamic DT 770 Pro 250 Ohm Студийные наушники",
                Maker = "Beyerdynamic",
                Section = "Студийные мониторы и аудио",
                GearType = "Наушники",
                UsageContext = "Студия",
                OriginCountry = "Германия",
                ReleaseYear = 2019,
                WarrantyMonths = 24,
                Tags = ["Закрытые", "Для сведения", "Для вокала"],
                Summary = "Классические закрытые наушники 250 Ом с мягкими серыми велюровыми амбушюрами.",
                EditorialNotes = "Сделанные в Германии студийные наушники с системой Bass Reflex для контролируемого низа и высокой шумоизоляцией. Версия 250 Ом оптимальна для работы с профессиональными аудиоинтерфейсами и усилителями.",
                BasePrice = 22900m,
                StockUnits = 11,
                ArtworkPath = "/assets/gear/beyer-dt770-pro.svg",
                IsSpotlight = true,
                TechSpecs = new()
                {
                    ["Тип конструкции"] = "Закрытые полноразмерные, велюровые амбушюры",
                    ["Драйверы"] = "45 мм динамические, технология Bass Reflex",
                    ["Импеданс"] = "250 Ом (для аудиоинтерфейсов и студийных усилителей)",
                    ["Диапазон частот"] = "5 – 35 000 Гц",
                    ["Чувствительность"] = "96 дБ",
                    ["Кабель и вес"] = "Несъёмный витой 3 м (3.5 мм + 6.3 мм адаптер); вес 270 г"
                }
            },
            new InstrumentItem
            {
                Id = 21,
                Title = "Focusrite Scarlett 2i2 (4th Gen) USB-C Аудиоинтерфейс",
                Maker = "Focusrite",
                Section = "Студийные мониторы и аудио",
                GearType = "Аудиоинтерфейсы",
                UsageContext = "Студия и портатив",
                OriginCountry = "Великобритания",
                ReleaseYear = 2023,
                WarrantyMonths = 36,
                Tags = ["USB-C / Thunderbolt", "XLR", "Для вокала", "Портативный"],
                Summary = "2 входа с запасом гейна +69 дБ, режим Air, Auto Gain, Clip Safe и конвертеры 120 дБ.",
                EditorialNotes = "Четвёртое поколение самого популярного компактного интерфейса: обновлённые преампы с +69 дБ усиления без труда раскачивают даже Shure SM7B, а функция Clip Safe автоматически спасает дубли от перегруза.",
                BasePrice = 25900m,
                StockUnits = 14,
                ArtworkPath = "/assets/gear/focusrite-scarlett-2i2.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Интерфейс и каналы"] = "USB-C (USB 2.0), 2 входа × 2 балансных выхода + выход наушников",
                    ["Конвертация (АЦП/ЦАП)"] = "24 бит / 192 кГц, динамический диапазон 120 дБ (ЦАП RedNet)",
                    ["Предусилители"] = "2x ультрамалошумящих преампа (+69 дБ), Air, Auto Gain, Clip Safe",
                    ["DSP и мониторинг"] = "Прямой мониторинг с нулевой задержкой, Loopback, без бортового DSP",
                    ["Питание и совместимость"] = "Питание по шине USB-C, macOS, Windows, iPadOS"
                }
            },
            new InstrumentItem
            {
                Id = 22,
                Title = "Boss DD-200 Digital Delay Гитарная педаль эффектов",
                Maker = "Boss",
                Section = "Микрофоны и педали эффектов",
                GearType = "Педали эффектов",
                UsageContext = "Студия и сцена",
                OriginCountry = "Япония",
                ReleaseYear = 2019,
                WarrantyMonths = 60,
                Tags = ["Цифра / DSP", "MIDI", "Стерео"],
                Summary = "12 режимов дилея 32-bit/96 кГц, лупер до 60 сек, экран и память на 127 пресетов.",
                EditorialNotes = "Компактный процессор задержки с 12 алгоритмами — от кристальной цифровой задержки и тёплой ленты до шиммера, барабанного эхо Binson Echorec и встроенного лупера на 60 секунд.",
                BasePrice = 31900m,
                StockUnits = 2,
                ArtworkPath = "/assets/gear/boss-dd200.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Тип эффекта и алгоритмы"] = "Цифровой дилей + лупер 60 с, 12 режимов (Analog, Tape, Tera Echo и др.)",
                    ["Конвертация / DSP"] = "32-bit/96 kHz АЦП/ЦАП, 32-bit обработка с плавающей точкой",
                    ["Режимы и пресеты"] = "127 пользовательских ячеек + Tap Tempo и Carryover",
                    ["Коммутация"] = "Стерео вход/выход, MIDI mini-TRS, Micro-USB, вход экспрессии",
                    ["Питание"] = "9V DC (225 мА) или 3 батарейки AA"
                }
            },
            new InstrumentItem
            {
                Id = 23,
                Title = "Audio-Technica AT-LP120XUSB Direct-Drive (Black)",
                Maker = "Audio-Technica",
                Section = "Виниловые проигрыватели и пластинки",
                GearType = "Виниловые проигрыватели",
                UsageContext = "Дом / Hi-Fi",
                OriginCountry = "Япония",
                ReleaseYear = 2019,
                WarrantyMonths = 24,
                Tags = ["Прямой привод", "Hi-Fi", "USB"],
                Summary = "Прямой привод с кварцевой стабилизацией, S-тонарм, AT-VM95E и встроенный фонокорректор.",
                EditorialNotes = "Надёжный проигрыватель с прямым приводом и высоким крутящим моментом, S-образным тонармом, съёмным шеллом и картриджем AT-VM95E. Встроенный отключаемый фонокорректор и USB-выход позволяют сразу подключиться к колонкам или ПК.",
                BasePrice = 44900m,
                StockUnits = 2,
                ArtworkPath = "/assets/gear/at-lp120xusb.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Привод и скорости"] = "Прямой (Direct-Drive), кварцевая стабилизация, 33 / 45 / 78 об/мин",
                    ["Тонарм"] = "S-образный балансный с антискейтингом и съёмным шеллом",
                    ["Картридж"] = "MM-головка AT-VM95E (эллиптический стилус)",
                    ["Опорный диск"] = "Литой алюминиевый с фетровым слипматом",
                    ["Фонокорректор / Выходы"] = "Встроенный отключаемый (Phono/Line RCA) + USB для оцифровки",
                    ["Шасси и вес"] = "Демпфированный композит + стробоскоп, питч-фейдер ±8/16%; вес 8.0 кг"
                }
            },
            new InstrumentItem
            {
                Id = 24,
                Title = "Pink Floyd — The Dark Side of the Moon (180g Remastered LP)",
                Maker = "Parlophone",
                Section = "Виниловые проигрыватели и пластинки",
                GearType = "Виниловые пластинки",
                UsageContext = "Дом / Hi-Fi",
                OriginCountry = "Германия",
                ReleaseYear = 2016,
                WarrantyMonths = 12,
                Tags = ["Hi-Fi", "Рок", "180g"],
                Summary = "Ремастер 2016 года от Джеймса Гатри на тяжёлом 180-граммовом виниле, разворотный конверт.",
                EditorialNotes = "Классический альбом 1973 года, отпечатанный в Европе на заводе Optimal Media на 180-граммовом виниле с ремастерингом Джеймса Гатри, Джоэла Планта и Берни Грундмана. В комплекте оригинальные постеры и наклейки.",
                BasePrice = 6400m,
                StockUnits = 9,
                ArtworkPath = "/assets/gear/vinyl-dark-side.svg",
                IsSpotlight = false,
                TechSpecs = new()
                {
                    ["Формат и вес"] = "1×LP 12\", 180 г чёрный аудиофильский винил",
                    ["Скорость вращения"] = "33 1/3 об/мин",
                    ["Мастеринг"] = "Ремастер с оригинальных аналоговых лент (James Guthrie / Bernie Grundman)",
                    ["Лейбл и год"] = "Pink Floyd Records / Parlophone (1973 / 2016 Remaster)",
                    ["Издание и упаковка"] = "Разворотный конверт Gatefold, 2 постера и 2 наклейки"
                }
            }
        ]);

        _reviews.AddRange([
            new ListenerReview
            {
                Id = "rev-sv-01",
                InstrumentId = 1,
                AccountId = member.AccountId,
                AuthorName = member.DisplayName,
                Stars = 5,
                Body = "Стратокастер 61-го года звучит невероятно живо. Нитролак приятно ощущается в руках, а нековый датчик даёт тот самый стеклянный колокол на чистом канале.",
                PublishedAt = DateTime.UtcNow.AddDays(-11),
                StudioResponse = "Максим, спасибо за отзыв! Нитроцеллюлозный лак и датчики Pure Vintage '61 действительно отлично раскрываются с ламповыми и Tone Master усилителями. Удачных сессий!",
                ResponderName = curator.DisplayName,
                RespondedAt = DateTime.UtcNow.AddDays(-10)
            },
            new ListenerReview
            {
                Id = "rev-sv-02",
                InstrumentId = 6,
                AccountId = member.AccountId,
                AuthorName = "Кирилл Давыдов",
                Stars = 5,
                Body = "Пересел на Genelec 8030C после бюджетных пятидюймовок — миксы сразу стали переноситься на другие системы с первого раза. Стереокартина как под микроскопом.",
                PublishedAt = DateTime.UtcNow.AddDays(-7),
                StudioResponse = null
            },
            new ListenerReview
            {
                Id = "rev-sv-03",
                InstrumentId = 9,
                AccountId = "acc-guest-demo",
                AuthorName = "Елена Воронова",
                Stars = 5,
                Body = "Шпон ореха вживую выглядит аккуратно. Настройка прижима заняла 10 минут, картридж Ortofon 2M Red звучит чисто даже на старых пластинках.",
                PublishedAt = DateTime.UtcNow.AddDays(-4),
                StudioResponse = null
            },
            new ListenerReview
            {
                Id = "rev-sv-04",
                InstrumentId = 11,
                AccountId = member.AccountId,
                AuthorName = member.DisplayName,
                Stars = 4,
                Body = "SM7B идеален для плотного дикторского голоса и тяжёлого рока. Учтите только, что нужен предусилитель с запасом гейна от +60 дБ или бустер.",
                PublishedAt = DateTime.UtcNow.AddDays(-2),
                StudioResponse = "Максим, верное замечание! Для SM7B отлично подходит встроенный Unison преамп в Apollo Twin X или любой линейный предусилитель +25 дБ.",
                ResponderName = curator.DisplayName,
                RespondedAt = DateTime.UtcNow.AddDays(-1)
            },
            new ListenerReview
            {
                Id = "rev-sv-05",
                InstrumentId = 2,
                AccountId = "acc-guest-demo-2",
                AuthorName = "Артём Громов",
                Stars = 5,
                Body = "Goldtop 50-х держит сустейн бесконечно, гриф удобный и плотный. Проверил в комнате на Покровке через Marshall DSL40CR — классика.",
                PublishedAt = DateTime.UtcNow.AddDays(-5)
            },
            new ListenerReview
            {
                Id = "rev-sv-06",
                InstrumentId = 17,
                AccountId = "acc-guest-demo-3",
                AuthorName = "Денис Орлов",
                Stars = 5,
                Body = "Лёгкий корпус из ясеня с камерами и скруглённые края грифа сразу чувствуются. Бриджевый сингл прорезает любой микс.",
                PublishedAt = DateTime.UtcNow.AddDays(-3)
            },
            new ListenerReview
            {
                Id = "rev-sv-07",
                InstrumentId = 19,
                AccountId = "acc-guest-demo-4",
                AuthorName = "Илья Соколов",
                Stars = 4,
                Body = "Yamaha HS8 честно показывают низ от 40 Гц, только ставьте подальше от стены и используйте Room Control.",
                PublishedAt = DateTime.UtcNow.AddDays(-6)
            },
            new ListenerReview
            {
                Id = "rev-sv-08",
                InstrumentId = 20,
                AccountId = "acc-guest-demo-5",
                AuthorName = "Мария Власова",
                Stars = 5,
                Body = "Велюровые амбушюры не давят даже после 4 часов записи, изоляция отличная. С Focusrite Scarlett 4th Gen запас громкости хороший.",
                PublishedAt = DateTime.UtcNow.AddDays(-1)
            },
            new ListenerReview
            {
                Id = "rev-sv-09",
                InstrumentId = 15,
                AccountId = "acc-guest-demo-6",
                AuthorName = "Павел Никитин",
                Stars = 5,
                Body = "Открытая сцена у HD 650 невероятно комфортная для длительного сведения, уши не устают совсем.",
                PublishedAt = DateTime.UtcNow.AddDays(-8)
            },
            new ListenerReview
            {
                Id = "rev-sv-10",
                InstrumentId = 21,
                AccountId = "acc-guest-demo-7",
                AuthorName = "Олег Степанов",
                Stars = 5,
                Body = "Наконец-то в Scarlett хватает усиления для динамических микрофонов без всяких Cloudlifter. Auto Gain экономит кучу времени.",
                PublishedAt = DateTime.UtcNow.AddDays(-3)
            }
        ]);

        var order1 = new VaultOrder
        {
            Id = "ord-sv-01",
            ReferenceCode = "SV-2026-4095",
            OwnerKey = member.AccountId,
            RecipientName = member.DisplayName,
            RecipientPhone = member.PhoneNumber,
            DestinationAddress = "Москва, ул. Большая Никитская, д. 19, кв. 14",
            DeliveryOption = ShippingOption.Courier,
            PaymentOption = "Банковская карта онлайн",
            MerchandiseSubtotal = 69900m,
            VoucherDiscount = 0m,
            DeliveryFee = 0m,
            GrandTotal = 69900m,
            CurrentStage = OrderStage.Delivered,
            PlacedAt = DateTime.UtcNow.AddDays(-6),
            Lines =
            [
                new OrderLineItem
                {
                    InstrumentId = 9,
                    Title = "Pro-Ject Debut Carbon EVO Satin Walnut",
                    ArtworkPath = "/assets/gear/project-carbon-evo.png",
                    UnitPrice = 69900m,
                    Quantity = 1
                }
            ],
            Timeline =
            [
                new OrderStageEvent { Stage = OrderStage.Created, Remark = "Заказ зарегистрирован на сайте", OccurredAt = DateTime.UtcNow.AddDays(-6) },
                new OrderStageEvent { Stage = OrderStage.Paid, Remark = "Оплата картой подтверждена", OccurredAt = DateTime.UtcNow.AddDays(-6).AddMinutes(4) },
                new OrderStageEvent { Stage = OrderStage.Dispatched, Remark = "Передан курьерской службе SoundVault", OccurredAt = DateTime.UtcNow.AddDays(-5) },
                new OrderStageEvent { Stage = OrderStage.Delivered, Remark = "Вручён получателю", OccurredAt = DateTime.UtcNow.AddDays(-4) }
            ]
        };

        var order2 = new VaultOrder
        {
            Id = "ord-sv-02",
            ReferenceCode = "SV-2026-4098",
            OwnerKey = member.AccountId,
            RecipientName = member.DisplayName,
            RecipientPhone = member.PhoneNumber,
            DestinationAddress = "Шоурум SoundVault: Москва, ул. Покровка, 28, стр. 2",
            DeliveryOption = ShippingOption.ShowroomPickup,
            PaymentOption = "СБП (по QR-коду)",
            AppliedVoucher = "VINYL10",
            MerchandiseSubtotal = 49900m,
            VoucherDiscount = 4990m,
            DeliveryFee = 0m,
            GrandTotal = 44910m,
            CurrentStage = OrderStage.Confirmed,
            PlacedAt = DateTime.UtcNow.AddDays(-2),
            Lines =
            [
                new OrderLineItem
                {
                    InstrumentId = 11,
                    Title = "Shure SM7B Динамический студийный микрофон",
                    ArtworkPath = "/assets/gear/shure-sm7b.png",
                    UnitPrice = 49900m,
                    Quantity = 1
                }
            ],
            Timeline =
            [
                new OrderStageEvent { Stage = OrderStage.Created, Remark = "Заказ оформлен с промокодом VINYL10", OccurredAt = DateTime.UtcNow.AddDays(-2) },
                new OrderStageEvent { Stage = OrderStage.Confirmed, Remark = "Микрофон проверен модератором и отложен в шоуруме", OccurredAt = DateTime.UtcNow.AddDays(-1) }
            ]
        };

        var order3 = new VaultOrder
        {
            Id = "ord-sv-03",
            ReferenceCode = "SV-2026-4100",
            OwnerKey = "acc-demo-buyer-02",
            RecipientName = "Тимур Лебедев",
            RecipientPhone = "+7 (916) 777-88-11",
            DestinationAddress = "Санкт-Петербург, наб. реки Фонтанки, 54",
            DeliveryOption = ShippingOption.Courier,
            PaymentOption = "Банковская карта онлайн",
            AppliedVoucher = "STUDIO15",
            MerchandiseSubtotal = 169000m,
            VoucherDiscount = 25350m,
            DeliveryFee = 0m,
            GrandTotal = 143650m,
            CurrentStage = OrderStage.Paid,
            PlacedAt = DateTime.UtcNow.AddHours(-16),
            Lines =
            [
                new OrderLineItem
                {
                    InstrumentId = 6,
                    Title = "Genelec 8030C Studio Monitor (Пара, Raw Aluminium)",
                    ArtworkPath = "/assets/gear/genelec-8030c.png",
                    UnitPrice = 169000m,
                    Quantity = 1
                }
            ],
            Timeline =
            [
                new OrderStageEvent { Stage = OrderStage.Created, Remark = "Заказ создан (промокод STUDIO15)", OccurredAt = DateTime.UtcNow.AddHours(-16) },
                new OrderStageEvent { Stage = OrderStage.Paid, Remark = "Оплачен онлайн", OccurredAt = DateTime.UtcNow.AddHours(-15) }
            ]
        };

        _orders.AddRange([order1, order2, order3]);

        _alerts.AddRange([
            new UserAlert
            {
                Id = "alrt-sv-01",
                OwnerKey = member.AccountId,
                Heading = "Заказ SV-2026-4098 готов к выдаче",
                Details = "Микрофон Shure SM7B прошёл проверку в шоуруме на Покровке, 28 и ждёт вас.",
                TargetPath = "/Orders/Track/ord-sv-02",
                Seen = false,
                CreatedAt = DateTime.UtcNow.AddHours(-5)
            },
            new UserAlert
            {
                Id = "alrt-sv-02",
                OwnerKey = member.AccountId,
                Heading = "Ответ модератора на ваш отзыв",
                Details = "Алина Соколова ответила на ваш комментарий к Shure SM7B.",
                TargetPath = "/Showcase/Item/11",
                Seen = true,
                CreatedAt = DateTime.UtcNow.AddDays(-1)
            }
        ]);

        _dialogEntries.AddRange([
            new SupportDialogEntry
            {
                Id = "dlg-sv-01",
                AuthorKey = curator.AccountId,
                AuthorName = curator.DisplayName,
                AuthorRole = VaultRoles.Curator,
                Text = "Чат шоурума на Покровке, 28. Отвечаем с 11:00 до 21:00 по заказам, наличию и подбору оборудования.",
                SentAt = DateTime.UtcNow.AddHours(-8)
            },
            new SupportDialogEntry
            {
                Id = "dlg-sv-02",
                AuthorKey = member.AccountId,
                AuthorName = member.DisplayName,
                AuthorRole = VaultRoles.Member,
                Text = "Здравствуйте! Можно ли при самовывозе проверить SM7B с моим аудиоинтерфейсом?",
                OrderReference = "SV-2026-4098",
                IsClosed = false,
                SentAt = DateTime.UtcNow.AddHours(-3)
            },
            new SupportDialogEntry
            {
                Id = "dlg-sv-03",
                AuthorKey = curator.AccountId,
                AuthorName = curator.DisplayName,
                AuthorRole = VaultRoles.Curator,
                Text = "Конечно! В комнате прослушивания уже подключены кабели XLR и фантомное питание, ждём вас сегодня до 21:00.",
                OrderReference = "SV-2026-4098",
                ParentEntryId = "dlg-sv-02",
                ParentAuthor = member.DisplayName,
                ParentSnippet = "Здравствуйте! Можно ли при самовывозе проверить SM7B с моим...",
                IsClosed = false,
                SentAt = DateTime.UtcNow.AddHours(-2)
            }
        ]);

        // накидываем стартовые лайки на товары, чтобы каталог сразу выглядел живым
        foreach (var inst in _instruments)
        {
            int seedLikes = 3 + ((inst.Id * 7) % 12);
            for (int k = 1; k <= seedLikes; k++)
            {
                _likes.Add(new LikeEntry
                {
                    OwnerKey = $"seed-listener-{k}",
                    InstrumentId = inst.Id,
                    LikedAt = DateTime.UtcNow.AddDays(-k)
                });
            }
        }
    }

    public List<InstrumentItem> ListInstruments()
    {
        _rwLock.EnterReadLock();
        try
        {
            return _instruments.Select(CloneInstrument).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public InstrumentItem? FindInstrument(int id)
    {
        _rwLock.EnterReadLock();
        try
        {
            var found = _instruments.FirstOrDefault(i => i.Id == id);
            return found == null ? null : CloneInstrument(found);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public InstrumentItem InsertInstrument(InstrumentItem item)
    {
        _rwLock.EnterWriteLock();
        try
        {
            item.Id = _instruments.Count > 0 ? _instruments.Max(x => x.Id) + 1 : 1;
            item.AddedAt = DateTime.UtcNow;
            var stored = CloneInstrument(item);
            _instruments.Add(stored);
            return CloneInstrument(stored);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void UpdateInstrument(InstrumentItem item)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var existing = _instruments.FirstOrDefault(x => x.Id == item.Id);
            if (existing == null) return;
            existing.Title = item.Title;
            existing.Maker = item.Maker;
            existing.Section = item.Section;
            if (!string.IsNullOrWhiteSpace(item.GearType)) existing.GearType = item.GearType;
            if (!string.IsNullOrWhiteSpace(item.UsageContext)) existing.UsageContext = item.UsageContext;
            existing.OriginCountry = item.OriginCountry;
            if (item.ReleaseYear > 0) existing.ReleaseYear = item.ReleaseYear;
            if (item.WarrantyMonths > 0) existing.WarrantyMonths = item.WarrantyMonths;
            existing.Tags = [..item.Tags];
            existing.Summary = item.Summary;
            existing.EditorialNotes = item.EditorialNotes;
            existing.BasePrice = item.BasePrice;
            existing.StockUnits = Math.Max(0, item.StockUnits);
            existing.ArtworkPath = item.ArtworkPath;
            existing.IsSpotlight = item.IsSpotlight;
            existing.TechSpecs = new Dictionary<string, string>(item.TechSpecs);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool RemoveInstrument(int id)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var item = _instruments.FirstOrDefault(x => x.Id == id);
            if (item == null) return false;
            _instruments.Remove(item);
            _bookmarks.RemoveAll(b => b.InstrumentId == id);
            _likes.RemoveAll(l => l.InstrumentId == id);
            _restockAlerts.RemoveAll(r => r.InstrumentId == id);
            foreach (var groups in _versusGroups.Values)
            {
                foreach (var key in groups.Keys.ToList())
                {
                    groups[key].Remove(id);
                    if (groups[key].Count == 0) groups.Remove(key);
                }
            }
            foreach (var bag in _bags.Values) bag.Lines.RemoveAll(l => l.InstrumentId == id);
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<string> SetStockWithWaitlistAlerts(int id, int newUnits)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var item = _instruments.FirstOrDefault(x => x.Id == id);
            if (item == null) return [];

            int prevUnits = item.StockUnits;
            item.StockUnits = Math.Max(0, newUnits);

            if (prevUnits <= 0 && item.StockUnits > 0)
            {
                return DispatchRestockAlertsLocked(item);
            }
            return [];
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    private List<string> DispatchRestockAlertsLocked(InstrumentItem item)
    {
        var waiting = _restockAlerts
            .Where(w => w.InstrumentId == item.Id && !w.AlertDispatched)
            .ToList();

        var notifiedOwners = new List<string>();
        foreach (var entry in waiting)
        {
            entry.AlertDispatched = true;
            _alerts.Add(new UserAlert
            {
                OwnerKey = entry.OwnerKey,
                Heading = "Товар снова в наличии",
                Details = $"Инструмент «{item.Title}» снова в наличии ({item.StockUnits} шт.) по цене {item.FinalPrice:N0} ₽.",
                TargetPath = $"/Showcase/Item/{item.Id}"
            });
            notifiedOwners.Add(entry.OwnerKey);
        }

        return notifiedOwners;
    }

    public List<VaultAccount> ListAccounts()
    {
        _rwLock.EnterReadLock();
        try
        {
            return _accounts.ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public VaultAccount? FindAccountByEmail(string email)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _accounts.FirstOrDefault(a => a.Email.Equals(email.Trim(), StringComparison.OrdinalIgnoreCase));
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public VaultAccount? FindAccountById(string accountId)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _accounts.FirstOrDefault(a => a.AccountId == accountId);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public void InsertAccount(VaultAccount account)
    {
        _rwLock.EnterWriteLock();
        try
        {
            _accounts.Add(account);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void ChangeAccountRole(string accountId, string newRole)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var acc = _accounts.FirstOrDefault(a => a.AccountId == accountId);
            if (acc != null) acc.AccessRole = newRole;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void ChangeAccountPassword(string accountId, string newDigest)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var acc = _accounts.FirstOrDefault(a => a.AccountId == accountId);
            if (acc != null) acc.PasswordDigest = newDigest;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool RemoveAccount(string accountId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var acc = _accounts.FirstOrDefault(a => a.AccountId == accountId);
            if (acc == null) return false;
            _accounts.Remove(acc);
            _bags.Remove(accountId);
            _bookmarks.RemoveAll(b => b.OwnerKey == accountId);
            _likes.RemoveAll(l => l.OwnerKey == accountId);
            _restockAlerts.RemoveAll(r => r.OwnerKey == accountId);
            _versusGroups.Remove(accountId);
            _alerts.RemoveAll(n => n.OwnerKey == accountId);
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public ShoppingBag GetBag(string ownerKey)
    {
        _rwLock.EnterWriteLock();
        try
        {
            if (!_bags.TryGetValue(ownerKey, out var bag))
            {
                bag = new ShoppingBag { OwnerKey = ownerKey };
                _bags[ownerKey] = bag;
            }

            foreach (var line in bag.Lines.ToList())
            {
                var item = _instruments.FirstOrDefault(i => i.Id == line.InstrumentId);
                if (item == null || item.IsSoldOut)
                {
                    bag.Lines.Remove(line);
                }
                else
                {
                    line.Quantity = Math.Min(line.Quantity, item.StockUnits);
                    line.UnitPrice = item.FinalPrice;
                    line.Title = item.Title;
                    line.ArtworkPath = item.ArtworkPath;
                }
            }

            return new ShoppingBag
            {
                OwnerKey = bag.OwnerKey,
                Lines = bag.Lines.Select(l => new BagLineItem
                {
                    InstrumentId = l.InstrumentId,
                    Title = l.Title,
                    ArtworkPath = l.ArtworkPath,
                    UnitPrice = l.UnitPrice,
                    Quantity = l.Quantity
                }).ToList()
            };
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void PutIntoBag(string ownerKey, int instrumentId, int qty)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var item = _instruments.FirstOrDefault(i => i.Id == instrumentId);
            if (item == null || item.IsSoldOut) return;

            if (!_bags.TryGetValue(ownerKey, out var bag))
            {
                bag = new ShoppingBag { OwnerKey = ownerKey };
                _bags[ownerKey] = bag;
            }

            var line = bag.Lines.FirstOrDefault(l => l.InstrumentId == instrumentId);
            int targetQty = Math.Min((line?.Quantity ?? 0) + Math.Max(1, qty), item.StockUnits);

            if (line == null)
            {
                bag.Lines.Add(new BagLineItem
                {
                    InstrumentId = item.Id,
                    Title = item.Title,
                    ArtworkPath = item.ArtworkPath,
                    UnitPrice = item.FinalPrice,
                    Quantity = targetQty
                });
            }
            else
            {
                line.Quantity = targetQty;
                line.UnitPrice = item.FinalPrice;
            }
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void SetBagLineQuantity(string ownerKey, int instrumentId, int qty)
    {
        _rwLock.EnterWriteLock();
        try
        {
            if (!_bags.TryGetValue(ownerKey, out var bag)) return;
            var line = bag.Lines.FirstOrDefault(l => l.InstrumentId == instrumentId);
            if (line == null) return;

            if (qty <= 0)
            {
                bag.Lines.Remove(line);
                return;
            }

            var item = _instruments.FirstOrDefault(i => i.Id == instrumentId);
            if (item == null || item.IsSoldOut)
            {
                bag.Lines.Remove(line);
                return;
            }

            line.Quantity = Math.Min(qty, item.StockUnits);
            line.UnitPrice = item.FinalPrice;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void DeleteBagLine(string ownerKey, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            if (_bags.TryGetValue(ownerKey, out var bag))
            {
                bag.Lines.RemoveAll(l => l.InstrumentId == instrumentId);
            }
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void EmptyBag(string ownerKey)
    {
        _rwLock.EnterWriteLock();
        try
        {
            if (_bags.TryGetValue(ownerKey, out var bag))
            {
                bag.Lines.Clear();
            }
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public PromoVoucher? ResolveVoucher(string? code)
    {
        if (string.IsNullOrWhiteSpace(code)) return null;
        var clean = code.Trim();
        return _vouchers.FirstOrDefault(v => v.Code.Equals(clean, StringComparison.OrdinalIgnoreCase));
    }

    public List<PromoVoucher> ListVouchers() => _vouchers.ToList();

    public List<VaultOrder> ListAllOrders()
    {
        _rwLock.EnterReadLock();
        try
        {
            return _orders.OrderByDescending(o => o.PlacedAt).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public List<VaultOrder> ListOwnerOrders(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _orders.Where(o => o.OwnerKey == ownerKey).OrderByDescending(o => o.PlacedAt).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public VaultOrder? FindOrderById(string id)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _orders.FirstOrDefault(o => o.Id == id);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public VaultOrder? FindOrderByCode(string referenceCode)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _orders.FirstOrDefault(o => o.ReferenceCode.Equals(referenceCode.Trim(), StringComparison.OrdinalIgnoreCase));
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public OrderCreationOutcome PlaceOrderAtomic(
        string ownerKey,
        string recipientName,
        string recipientPhone,
        string destinationAddress,
        string paymentOption,
        string? buyerNote,
        string deliveryOption = ShippingOption.Courier,
        string? voucherCode = null)
    {
        // все делаем под одним write-локом: проверяем остатки, списываем склад, создаем заказ и чистим корзину
        _rwLock.EnterWriteLock();
        try
        {
            if (!_bags.TryGetValue(ownerKey, out var bag) || bag.Lines.Count == 0)
            {
                return new OrderCreationOutcome(false, "Ваша корзина пуста. Добавьте инструменты перед оформлением.", null);
            }

            foreach (var line in bag.Lines)
            {
                var item = _instruments.FirstOrDefault(i => i.Id == line.InstrumentId);
                if (item == null)
                {
                    return new OrderCreationOutcome(false, $"Позиция «{line.Title}» больше не представлена в каталоге.", null);
                }
                if (item.StockUnits < line.Quantity)
                {
                    return new OrderCreationOutcome(
                        false,
                        $"Недостаточно единиц «{item.Title}» на складе (доступно {item.StockUnits} шт.).",
                        null);
                }
            }

            var orderLines = new List<OrderLineItem>();
            foreach (var line in bag.Lines)
            {
                var item = _instruments.First(i => i.Id == line.InstrumentId);
                decimal unitPrice = item.FinalPrice;
                item.StockUnits -= line.Quantity;

                orderLines.Add(new OrderLineItem
                {
                    InstrumentId = item.Id,
                    Title = item.Title,
                    ArtworkPath = item.ArtworkPath,
                    UnitPrice = unitPrice,
                    Quantity = line.Quantity
                });
            }

            decimal subtotal = orderLines.Sum(l => l.LineTotal);
            decimal discount = 0m;
            bool freeDeliveryVoucher = false;
            string? appliedVoucher = null;

            if (!string.IsNullOrWhiteSpace(voucherCode))
            {
                var voucher = ResolveVoucher(voucherCode);
                if (voucher == null)
                {
                    RestoreOrderLinesStockLocked(orderLines);
                    return new OrderCreationOutcome(false, $"Промокод «{voucherCode.Trim()}» не найден.", null);
                }
                if (subtotal < voucher.MinimumSpend)
                {
                    RestoreOrderLinesStockLocked(orderLines);
                    return new OrderCreationOutcome(
                        false,
                        $"Промокод {voucher.Code} действует при сумме заказа от {voucher.MinimumSpend:N0} ₽.",
                        null);
                }

                appliedVoucher = voucher.Code;
                freeDeliveryVoucher = voucher.GrantsFreeDelivery;
                if (voucher.PercentOff > 0)
                {
                    discount = Math.Round(subtotal * voucher.PercentOff / 100m, 0);
                }
            }

            decimal afterDiscount = Math.Max(0m, subtotal - discount);
            decimal deliveryFee = ShippingOption.ComputeCost(afterDiscount, deliveryOption, freeDeliveryVoucher);
            decimal grandTotal = afterDiscount + deliveryFee;

            _orderSequence++;
            var order = new VaultOrder
            {
                ReferenceCode = $"SV-2026-{_orderSequence}",
                OwnerKey = ownerKey,
                RecipientName = recipientName.Trim(),
                RecipientPhone = recipientPhone.Trim(),
                DestinationAddress = deliveryOption == ShippingOption.ShowroomPickup && string.IsNullOrWhiteSpace(destinationAddress)
                    ? "Шоурум SoundVault: Москва, ул. Покровка, 28, стр. 2"
                    : destinationAddress.Trim(),
                DeliveryOption = deliveryOption,
                PaymentOption = paymentOption,
                BuyerNote = string.IsNullOrWhiteSpace(buyerNote) ? null : buyerNote.Trim(),
                AppliedVoucher = appliedVoucher,
                MerchandiseSubtotal = subtotal,
                VoucherDiscount = discount,
                DeliveryFee = deliveryFee,
                GrandTotal = grandTotal,
                CurrentStage = OrderStage.Created,
                Lines = orderLines,
                Timeline =
                [
                    new OrderStageEvent
                    {
                        Stage = OrderStage.Created,
                        Remark = appliedVoucher != null
                            ? $"Заказ создан с промокодом {appliedVoucher}"
                            : "Заказ успешно оформлен",
                        OccurredAt = DateTime.UtcNow
                    }
                ]
            };

            _orders.Add(order);
            bag.Lines.Clear();

            _alerts.Add(new UserAlert
            {
                OwnerKey = ownerKey,
                Heading = $"Заказ {order.ReferenceCode} оформлен",
                Details = $"Сумма к оплате: {order.GrandTotal:N0} ₽ ({order.DeliveryOption}).",
                TargetPath = $"/Orders/Track/{order.Id}"
            });

            return new OrderCreationOutcome(true, null, order);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    private void RestoreOrderLinesStockLocked(IEnumerable<OrderLineItem> lines)
    {
        foreach (var line in lines)
        {
            var item = _instruments.FirstOrDefault(i => i.Id == line.InstrumentId);
            if (item == null) continue;
            int before = item.StockUnits;
            item.StockUnits += line.Quantity;
            if (before <= 0 && item.StockUnits > 0)
            {
                DispatchRestockAlertsLocked(item);
            }
        }
    }

    public void AdvanceOrderStage(string orderId, string nextStage)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var order = _orders.FirstOrDefault(o => o.Id == orderId);
            if (order == null || order.CurrentStage == nextStage) return;

            if (nextStage == OrderStage.Cancelled && order.CurrentStage != OrderStage.Cancelled)
            {
                // при отмене возвращаем позиции обратно на склад
                RestoreOrderLinesStockLocked(order.Lines);
            }

            order.CurrentStage = nextStage;
            order.Timeline.Add(new OrderStageEvent
            {
                Stage = nextStage,
                Remark = $"Статус изменён на «{nextStage}»",
                OccurredAt = DateTime.UtcNow
            });

            _alerts.Add(new UserAlert
            {
                OwnerKey = order.OwnerKey,
                Heading = $"Обновление по заказу {order.ReferenceCode}",
                Details = $"Текущий этап: «{nextStage}».",
                TargetPath = $"/Orders/Track/{order.Id}"
            });
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public OrderMutationOutcome UpdateOrderDetails(
        string orderId,
        string recipientName,
        string recipientPhone,
        string destinationAddress,
        string? buyerNote,
        string nextStage)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var order = _orders.FirstOrDefault(o => o.Id == orderId);
            if (order == null) return new OrderMutationOutcome(false, "Заказ не найден.");
            if (!OrderStage.All.Contains(nextStage)) return new OrderMutationOutcome(false, "Некорректный статус заказа.");

            order.RecipientName = recipientName.Trim();
            order.RecipientPhone = recipientPhone.Trim();
            order.DestinationAddress = destinationAddress.Trim();
            order.BuyerNote = string.IsNullOrWhiteSpace(buyerNote) ? null : buyerNote.Trim();

            if (order.CurrentStage != nextStage)
            {
                if (nextStage == OrderStage.Cancelled && order.CurrentStage != OrderStage.Cancelled)
                {
                    RestoreOrderLinesStockLocked(order.Lines);
                }
                order.CurrentStage = nextStage;
                order.Timeline.Add(new OrderStageEvent
                {
                    Stage = nextStage,
                    Remark = $"Данные или статус обновлены сотрудником: «{nextStage}»",
                    OccurredAt = DateTime.UtcNow
                });
                _alerts.Add(new UserAlert
                {
                    OwnerKey = order.OwnerKey,
                    Heading = $"Заказ {order.ReferenceCode} обновлён",
                    Details = $"Статус заказа: «{nextStage}».",
                    TargetPath = $"/Orders/Track/{order.Id}"
                });
            }
            else
            {
                order.Timeline.Add(new OrderStageEvent
                {
                    Stage = order.CurrentStage,
                    Remark = "Реквизиты доставки обновлены сотрудником",
                    OccurredAt = DateTime.UtcNow
                });
            }

            return new OrderMutationOutcome(true, null);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public OrderMutationOutcome CancelOrder(string orderId, string actorKey, bool isStaff)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var order = _orders.FirstOrDefault(o => o.Id == orderId);
            if (order == null) return new OrderMutationOutcome(false, "Заказ не найден.");
            if (order.OwnerKey != actorKey && !isStaff) return new OrderMutationOutcome(false, "Недостаточно прав для отмены заказа.");

            if (order.CurrentStage == OrderStage.Cancelled)
                return new OrderMutationOutcome(false, "Заказ уже аннулирован.");

            if (order.CurrentStage == OrderStage.Dispatched || order.CurrentStage == OrderStage.Delivered)
                return new OrderMutationOutcome(false, "Нельзя отменить заказ, который уже передан в доставку.");

            RestoreOrderLinesStockLocked(order.Lines);
            order.CurrentStage = OrderStage.Cancelled;
            order.Timeline.Add(new OrderStageEvent
            {
                Stage = OrderStage.Cancelled,
                Remark = isStaff ? "Аннулирован сотрудником студии" : "Отменён покупателем",
                OccurredAt = DateTime.UtcNow
            });

            _alerts.Add(new UserAlert
            {
                OwnerKey = order.OwnerKey,
                Heading = $"Заказ {order.ReferenceCode} отменён",
                Details = "Позиции заказа возвращены на склад.",
                TargetPath = $"/Orders/Track/{order.Id}"
            });

            return new OrderMutationOutcome(true, null);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public OrderMutationOutcome MarkOrderPaid(string orderId, string actorKey, bool isStaff)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var order = _orders.FirstOrDefault(o => o.Id == orderId);
            if (order == null) return new OrderMutationOutcome(false, "Заказ не найден.");
            if (order.OwnerKey != actorKey && !isStaff) return new OrderMutationOutcome(false, "Нет доступа к оплате этого заказа.");
            if (order.CurrentStage == OrderStage.Cancelled) return new OrderMutationOutcome(false, "Невозможно оплатить аннулированный заказ.");
            if (order.CurrentStage != OrderStage.Created) return new OrderMutationOutcome(false, "Заказ уже оплачен или передан в обработку.");

            order.CurrentStage = OrderStage.Paid;
            order.Timeline.Add(new OrderStageEvent
            {
                Stage = OrderStage.Paid,
                Remark = $"Успешная оплата ({order.PaymentOption})",
                OccurredAt = DateTime.UtcNow
            });

            _alerts.Add(new UserAlert
            {
                OwnerKey = order.OwnerKey,
                Heading = $"Оплата заказа {order.ReferenceCode} прошла",
                Details = $"Платёж на сумму {order.GrandTotal:N0} ₽ подтверждён. Готовим инструмент к отправке.",
                TargetPath = $"/Orders/Track/{order.Id}"
            });

            return new OrderMutationOutcome(true, null);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool RemoveOrder(string orderId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var order = _orders.FirstOrDefault(o => o.Id == orderId);
            if (order == null) return false;
            _orders.Remove(order);
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<ListenerReview> ListAllReviews()
    {
        _rwLock.EnterReadLock();
        try
        {
            return _reviews.OrderByDescending(r => r.PublishedAt).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public ListenerReview? FindReview(string reviewId)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _reviews.FirstOrDefault(r => r.Id == reviewId);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public List<ListenerReview> ListInstrumentReviews(int instrumentId)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _reviews.Where(r => r.InstrumentId == instrumentId)
                .OrderByDescending(r => r.PublishedAt)
                .ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public void InsertReview(ListenerReview review)
    {
        _rwLock.EnterWriteLock();
        try
        {
            _reviews.Add(review);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void AttachStudioResponse(string reviewId, string responderName, string responseText)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var rev = _reviews.FirstOrDefault(r => r.Id == reviewId);
            if (rev == null) return;
            rev.StudioResponse = responseText;
            rev.ResponderName = responderName;
            rev.RespondedAt = DateTime.UtcNow;

            var inst = _instruments.FirstOrDefault(i => i.Id == rev.InstrumentId);
            _alerts.Add(new UserAlert
            {
                OwnerKey = rev.AccountId,
                Heading = "Ответ студии на ваш отзыв",
                Details = $"{responderName} прокомментировал ваш отзыв на «{inst?.Title ?? "товар"}».",
                TargetPath = $"/Showcase/Item/{rev.InstrumentId}"
            });
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool RemoveReview(string reviewId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var rev = _reviews.FirstOrDefault(r => r.Id == reviewId);
            if (rev == null) return false;
            _reviews.Remove(rev);
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<int> ListBookmarkedIds(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _bookmarks.Where(b => b.OwnerKey == ownerKey).Select(b => b.InstrumentId).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public bool ToggleBookmark(string ownerKey, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var existing = _bookmarks.FirstOrDefault(b => b.OwnerKey == ownerKey && b.InstrumentId == instrumentId);
            if (existing != null)
            {
                _bookmarks.Remove(existing);
                return false;
            }
            _bookmarks.Add(new BookmarkEntry { OwnerKey = ownerKey, InstrumentId = instrumentId });
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<int> ListLikedIds(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _likes.Where(l => l.OwnerKey == ownerKey).Select(l => l.InstrumentId).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public Dictionary<int, int> GetAllLikesCounts()
    {
        _rwLock.EnterReadLock();
        try
        {
            return _likes.GroupBy(l => l.InstrumentId).ToDictionary(g => g.Key, g => g.Count());
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public int CountInstrumentLikes(int instrumentId)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _likes.Count(l => l.InstrumentId == instrumentId);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public (bool Liked, int TotalLikes) ToggleLike(string ownerKey, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var existing = _likes.FirstOrDefault(l => l.OwnerKey == ownerKey && l.InstrumentId == instrumentId);
            bool liked;
            if (existing != null)
            {
                _likes.Remove(existing);
                liked = false;
            }
            else
            {
                _likes.Add(new LikeEntry { OwnerKey = ownerKey, InstrumentId = instrumentId });
                liked = true;
            }
            int total = _likes.Count(l => l.InstrumentId == instrumentId);
            return (liked, total);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    private static string ResolveVersusGroupKey(InstrumentItem item) =>
        !string.IsNullOrWhiteSpace(item.GearType) ? item.GearType : item.Section;

    public List<int> ListVersusIds(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            if (!_versusGroups.TryGetValue(ownerKey, out var groups)) return [];
            return groups.Values.SelectMany(x => x).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public Dictionary<string, List<int>> ListVersusGroups(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            var result = new Dictionary<string, List<int>>(StringComparer.OrdinalIgnoreCase);
            if (!_versusGroups.TryGetValue(ownerKey, out var groups)) return result;

            var validIds = _instruments.Select(i => i.Id).ToHashSet();
            foreach (var kv in groups)
            {
                var ids = kv.Value.Where(validIds.Contains).ToList();
                if (ids.Count > 0) result[kv.Key] = ids;
            }
            return result;
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public bool ToggleVersus(string ownerKey, int instrumentId) =>
        ToggleVersusGrouped(ownerKey, instrumentId).Active;

    public VersusToggleResult ToggleVersusGrouped(string ownerKey, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var instrument = _instruments.FirstOrDefault(i => i.Id == instrumentId);
            if (instrument == null)
            {
                return new VersusToggleResult(false, false, string.Empty, 0, 0, [], [], "Позиция не найдена.");
            }

            if (!_versusGroups.TryGetValue(ownerKey, out var groups))
            {
                groups = new Dictionary<string, List<int>>(StringComparer.OrdinalIgnoreCase);
                _versusGroups[ownerKey] = groups;
            }

            // подчищаем удаленные товары, если они еще висели в списке сравнения
            var validIds = _instruments.Select(i => i.Id).ToHashSet();
            foreach (var key in groups.Keys.ToList())
            {
                groups[key].RemoveAll(id => !validIds.Contains(id));
                if (groups[key].Count == 0) groups.Remove(key);
            }

            var targetGroup = ResolveVersusGroupKey(instrument);
            if (!groups.TryGetValue(targetGroup, out var list))
            {
                list = [];
                groups[targetGroup] = list;
            }

            bool active;
            if (list.Contains(instrumentId))
            {
                list.Remove(instrumentId);
                active = false;
                if (list.Count == 0) groups.Remove(targetGroup);
            }
            else
            {
                if (list.Count >= 4) list.RemoveAt(0);
                list.Add(instrumentId);
                active = true;
            }

            var groupIds = groups.TryGetValue(targetGroup, out var currentGroupList)
                ? currentGroupList.ToList()
                : [];
            var allIds = groups.Values.SelectMany(x => x).ToList();

            return new VersusToggleResult(
                Ok: true,
                Active: active,
                TargetGearType: targetGroup,
                GroupCount: groupIds.Count,
                TotalCount: allIds.Count,
                AllComparedIds: allIds,
                GroupIds: groupIds,
                Message: null
            );
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void ClearVersusGroup(string ownerKey, string gearType)
    {
        if (string.IsNullOrWhiteSpace(gearType)) return;
        _rwLock.EnterWriteLock();
        try
        {
            if (_versusGroups.TryGetValue(ownerKey, out var groups))
            {
                groups.Remove(gearType.Trim());
            }
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void ClearVersus(string ownerKey)
    {
        _rwLock.EnterWriteLock();
        try
        {
            if (_versusGroups.TryGetValue(ownerKey, out var groups)) groups.Clear();
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<RestockAlert> ListRestockAlerts(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _restockAlerts.Where(r => r.OwnerKey == ownerKey).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public bool SubscribeRestockAlert(string ownerKey, string email, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var existing = _restockAlerts.FirstOrDefault(r => r.OwnerKey == ownerKey && r.InstrumentId == instrumentId && !r.AlertDispatched);
            if (existing != null) return false;

            _restockAlerts.Add(new RestockAlert
            {
                OwnerKey = ownerKey,
                ContactEmail = email.Trim(),
                InstrumentId = instrumentId
            });
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void UnsubscribeRestockAlert(string ownerKey, int instrumentId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            _restockAlerts.RemoveAll(r => r.OwnerKey == ownerKey && r.InstrumentId == instrumentId);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<UserAlert> ListAlerts(string ownerKey)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _alerts.Where(a => a.OwnerKey == ownerKey)
                .OrderByDescending(a => a.CreatedAt)
                .ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public void PushAlert(UserAlert alert)
    {
        _rwLock.EnterWriteLock();
        try
        {
            _alerts.Add(alert);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void MarkAlertSeen(string ownerKey, string alertId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var alert = _alerts.FirstOrDefault(a => a.Id == alertId && a.OwnerKey == ownerKey);
            if (alert != null) alert.Seen = true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public void MarkAlertsSeenBatch(string ownerKey, IEnumerable<string> alertIds)
    {
        var set = alertIds.ToHashSet();
        _rwLock.EnterWriteLock();
        try
        {
            foreach (var a in _alerts.Where(a => a.OwnerKey == ownerKey && set.Contains(a.Id)))
            {
                a.Seen = true;
            }
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public List<SupportDialogEntry> ListDialogEntries(bool ticketsOnly = false)
    {
        _rwLock.EnterReadLock();
        try
        {
            var query = _dialogEntries.AsEnumerable();
            if (ticketsOnly) query = query.Where(e => e.IsOrderTicket);
            return query.OrderBy(e => e.SentAt).ToList();
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public SupportDialogEntry? FindDialogEntry(string entryId)
    {
        _rwLock.EnterReadLock();
        try
        {
            return _dialogEntries.FirstOrDefault(e => e.Id == entryId);
        }
        finally
        {
            _rwLock.ExitReadLock();
        }
    }

    public void AppendDialogEntry(SupportDialogEntry entry)
    {
        _rwLock.EnterWriteLock();
        try
        {
            _dialogEntries.Add(entry);
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool RemoveDialogEntry(string entryId)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var item = _dialogEntries.FirstOrDefault(e => e.Id == entryId);
            if (item == null) return false;
            _dialogEntries.Remove(item);
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    public bool SetDialogTicketClosed(string entryId, bool isClosed)
    {
        _rwLock.EnterWriteLock();
        try
        {
            var item = _dialogEntries.FirstOrDefault(e => e.Id == entryId);
            if (item == null) return false;

            item.IsClosed = isClosed;
            if (!string.IsNullOrEmpty(item.OrderReference))
            {
                foreach (var sibling in _dialogEntries.Where(e => e.OrderReference == item.OrderReference))
                {
                    sibling.IsClosed = isClosed;
                }
            }
            return true;
        }
        finally
        {
            _rwLock.ExitWriteLock();
        }
    }

    private static InstrumentItem CloneInstrument(InstrumentItem src) => new()
    {
        Id = src.Id,
        Title = src.Title,
        Maker = src.Maker,
        Section = src.Section,
        GearType = src.GearType,
        UsageContext = src.UsageContext,
        OriginCountry = src.OriginCountry,
        ReleaseYear = src.ReleaseYear,
        WarrantyMonths = src.WarrantyMonths,
        Tags = [..src.Tags],
        Summary = src.Summary,
        EditorialNotes = src.EditorialNotes,
        BasePrice = src.BasePrice,
        StockUnits = src.StockUnits,
        ArtworkPath = src.ArtworkPath,
        IsSpotlight = src.IsSpotlight,
        AddedAt = src.AddedAt,
        TechSpecs = new Dictionary<string, string>(src.TechSpecs)
    };
}
