using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application;

public class CatalogService(IVaultDatabase db)
{
    public static readonly string[] KnownGearTypes =
    [
        "Электрогитары",
        "Гитарные усилители",
        "Синтезаторы",
        "Студийные мониторы",
        "Наушники",
        "Аудиоинтерфейсы",
        "Микрофоны",
        "Педали эффектов",
        "Виниловые проигрыватели",
        "Виниловые пластинки"
    ];

    public static readonly string[] KnownMakers =
    [
        "Fender", "Gibson", "Marshall", "Teenage Engineering", "Moog", "Korg",
        "Genelec", "Adam Audio", "Yamaha", "Universal Audio", "Focusrite",
        "Audio-Technica", "Sennheiser", "Beyerdynamic", "Pro-Ject",
        "Shure", "Neumann", "Strymon", "Boss", "Analogue Productions", "Parlophone"
    ];

    public static readonly IReadOnlyDictionary<string, string[]> StandardSpecKeysByGearType =
        new Dictionary<string, string[]>(StringComparer.OrdinalIgnoreCase)
        {
            ["Электрогитары"] = ["Корпус", "Гриф и накладка", "Звукосниматели", "Бридж", "Мензура / Лады", "Комплектация"],
            ["Гитарные усилители"] = ["Тип и мощность", "Динамик", "Каналы и эквалайзер", "Эффекты", "Выходы и аттенюатор", "Вес"],
            ["Синтезаторы"] = ["Архитектура / Полифония", "Осцилляторы и синтез", "Клавиатура", "Фильтр и эффекты", "Секвенсор", "Коммутация и питание"],
            ["Студийные мониторы"] = ["Динамики и мощность", "Частотный диапазон", "Макс. SPL", "Корпус и акустика", "Входы и коррекция", "Комплектация"],
            ["Аудиоинтерфейсы"] = ["Интерфейс и каналы", "Конвертация (АЦП/ЦАП)", "Предусилители", "DSP и мониторинг", "Питание и совместимость"],
            ["Наушники"] = ["Тип конструкции", "Драйверы", "Импеданс", "Диапазон частот", "Чувствительность", "Кабель и вес"],
            ["Виниловые проигрыватели"] = ["Привод и скорости", "Тонарм", "Картридж", "Опорный диск", "Фонокорректор / Выходы", "Шасси и вес"],
            ["Виниловые пластинки"] = ["Формат и вес", "Скорость вращения", "Мастеринг", "Лейбл и год", "Издание и упаковка"],
            ["Микрофоны"] = ["Тип капсюля", "Диаграмма направленности", "Частотный диапазон", "Импеданс / Шум", "Макс. SPL", "Комплектация"],
            ["Педали эффектов"] = ["Тип эффекта и алгоритмы", "Конвертация / DSP", "Режимы и пресеты", "Коммутация", "Питание"]
        };

    public static List<string> GetOrderedSpecKeys(string? gearType, IEnumerable<ShowcaseCardModel> items)
    {
        var seen = new HashSet<string>(StringComparer.OrdinalIgnoreCase);
        var ordered = new List<string>();

        if (!string.IsNullOrWhiteSpace(gearType) && StandardSpecKeysByGearType.TryGetValue(gearType, out var standard))
        {
            foreach (var k in standard)
            {
                if (items.Any(i => i.TechSpecs.ContainsKey(k)) && seen.Add(k))
                {
                    ordered.Add(k);
                }
            }
        }

        foreach (var item in items)
        {
            foreach (var k in item.TechSpecs.Keys)
            {
                if (seen.Add(k)) ordered.Add(k);
            }
        }

        return ordered;
    }

    public List<string> GetSections() =>
        db.ListInstruments()
          .Select(i => i.Section)
          .Distinct()
          .OrderBy(s => s)
          .ToList();

    public Dictionary<string, int> GetSectionCounts() =>
        db.ListInstruments()
          .GroupBy(i => i.Section)
          .ToDictionary(g => g.Key, g => g.Count());

    public List<(string GearType, int Count)> GetGearTypeFacets(string? section = null)
    {
        var items = db.ListInstruments().AsEnumerable();
        if (!string.IsNullOrWhiteSpace(section) && section != "Все")
        {
            items = items.Where(i => i.Section.Equals(section, StringComparison.OrdinalIgnoreCase));
        }

        return items
            .Where(i => !string.IsNullOrWhiteSpace(i.GearType))
            .GroupBy(i => i.GearType)
            .Select(g => (GearType: g.Key, Count: g.Count()))
            .OrderByDescending(x => x.Count)
            .ThenBy(x => x.GearType)
            .ToList();
    }

    public List<(string Maker, int Count)> GetMakerFacets() =>
        db.ListInstruments()
          .GroupBy(i => i.Maker)
          .Select(g => (Maker: g.Key, Count: g.Count()))
          .OrderByDescending(x => x.Count)
          .ThenBy(x => x.Maker)
          .ToList();

    public List<string> GetUsageContexts() =>
        db.ListInstruments()
          .Select(i => i.UsageContext)
          .Where(u => !string.IsNullOrWhiteSpace(u))
          .Distinct()
          .OrderBy(u => u)
          .ToList();

    public List<(string Tag, int Count)> GetTagFacets() =>
        db.ListInstruments()
          .SelectMany(i => i.Tags)
          .GroupBy(t => t)
          .Select(g => (Tag: g.Key, Count: g.Count()))
          .OrderByDescending(x => x.Count)
          .ThenBy(x => x.Tag)
          .ToList();

    public (decimal Min, decimal Max) GetPriceBounds()
    {
        var all = db.ListInstruments();
        if (all.Count == 0) return (0m, 350000m);
        return (Math.Floor(all.Min(i => i.FinalPrice) / 1000m) * 1000m,
                Math.Ceiling(all.Max(i => i.FinalPrice) / 1000m) * 1000m);
    }

    private List<ShowcaseCardModel> BuildAllCards(string? ownerKey)
    {
        var all = db.ListInstruments();
        var reviews = db.ListAllReviews();
        var favSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListBookmarkedIds(ownerKey).ToHashSet();
        var cmpSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListVersusIds(ownerKey).ToHashSet();
        var likedSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListLikedIds(ownerKey).ToHashSet();
        var likesCounts = db.GetAllLikesCounts();

        return all.Select(i =>
        {
            var itemReviews = reviews.Where(r => r.InstrumentId == i.Id).ToList();
            double avg = itemReviews.Count > 0 ? Math.Round(itemReviews.Average(r => r.Stars), 1) : 0;
            int likes = likesCounts.GetValueOrDefault(i.Id, 0);
            return ToCard(i, avg, itemReviews.Count, favSet.Contains(i.Id), cmpSet.Contains(i.Id), likes, likedSet.Contains(i.Id));
        }).ToList();
    }

    private static bool MatchesFilter(ShowcaseCardModel c, ShowcaseFilter filter, string? excludeDimension = null)
    {
        if (excludeDimension != "section" && excludeDimension != "section_and_type" &&
            !string.IsNullOrWhiteSpace(filter.Section) && filter.Section != "Все")
        {
            if (!c.Section.Equals(filter.Section, StringComparison.OrdinalIgnoreCase))
                return false;
        }

        if (excludeDimension != "gearType" && excludeDimension != "section_and_type" &&
            !string.IsNullOrWhiteSpace(filter.GearType) && filter.GearType != "Все")
        {
            if (!c.GearType.Equals(filter.GearType, StringComparison.OrdinalIgnoreCase))
                return false;
        }

        if (excludeDimension != "makers")
        {
            var selectedMakers = (filter.Makers ?? [])
                .Where(m => !string.IsNullOrWhiteSpace(m) && m != "Все")
                .ToList();
            if (selectedMakers.Count == 0 && !string.IsNullOrWhiteSpace(filter.Maker) && filter.Maker != "Все")
            {
                selectedMakers.Add(filter.Maker);
            }
            if (selectedMakers.Count > 0 && !selectedMakers.Any(m => m.Equals(c.Maker, StringComparison.OrdinalIgnoreCase)))
            {
                return false;
            }
        }

        if (excludeDimension != "years" && filter.Years != null && filter.Years.Length > 0)
        {
            if (!filter.Years.Contains(c.ReleaseYear))
                return false;
        }

        if (excludeDimension != "clearance" && filter.OnlyClearance && !c.HasClearanceDiscount)
            return false;

        if (excludeDimension != "available" && filter.OnlyAvailable && c.IsSoldOut)
            return false;

        if (excludeDimension != "spotlight" && filter.OnlySpotlight && !c.IsSpotlight)
            return false;

        if (excludeDimension != "usage" && !string.IsNullOrWhiteSpace(filter.Usage) && filter.Usage != "Все")
        {
            if (!c.UsageContext.Contains(filter.Usage, StringComparison.OrdinalIgnoreCase))
                return false;
        }

        if (excludeDimension != "tags")
        {
            var selectedTags = (filter.Tags ?? [])
                .Where(t => !string.IsNullOrWhiteSpace(t))
                .ToList();
            if (selectedTags.Count > 0 && !selectedTags.All(t => c.Tags.Any(it => it.Equals(t, StringComparison.OrdinalIgnoreCase))))
                return false;
        }

        if (excludeDimension != "price")
        {
            if (filter.MinPrice.HasValue && c.FinalPrice < filter.MinPrice.Value)
                return false;
            if (filter.MaxPrice.HasValue && c.FinalPrice > filter.MaxPrice.Value)
                return false;
        }

        if (excludeDimension != "minRating" && filter.MinRating.HasValue && filter.MinRating.Value > 0)
        {
            if (c.AverageStars < filter.MinRating.Value)
                return false;
        }

        if (!string.IsNullOrWhiteSpace(filter.Search))
        {
            var term = filter.Search.Trim();
            bool hit =
                c.Title.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.Maker.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.Section.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.GearType.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.UsageContext.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.OriginCountry.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.ReleaseYear.ToString() == term ||
                c.Summary.Contains(term, StringComparison.OrdinalIgnoreCase) ||
                c.Tags.Any(t => t.Contains(term, StringComparison.OrdinalIgnoreCase)) ||
                c.TechSpecs.Values.Any(v => v.Contains(term, StringComparison.OrdinalIgnoreCase)) ||
                c.Id.ToString() == term;
            if (!hit) return false;
        }

        return true;
    }

    public ShowcaseFacetsResult ComputeCrossFacets(ShowcaseFilter filter, string? ownerKey)
    {
        var all = BuildAllCards(ownerKey);

        var allSections = all.Select(c => c.Section).Where(s => !string.IsNullOrWhiteSpace(s)).Distinct().OrderBy(s => s).ToList();
        var allGearTypes = all.Select(c => c.GearType).Where(g => !string.IsNullOrWhiteSpace(g)).Distinct().OrderBy(g => g).ToList();
        var allMakers = all.Select(c => c.Maker).Where(m => !string.IsNullOrWhiteSpace(m)).Distinct().OrderBy(m => m).ToList();
        var allYears = all.Select(c => c.ReleaseYear).Distinct().OrderByDescending(y => y).ToList();
        var allUsages = all.Select(c => c.UsageContext).Where(u => !string.IsNullOrWhiteSpace(u)).Distinct().OrderBy(u => u).ToList();
        var allTags = all.SelectMany(c => c.Tags).Where(t => !string.IsNullOrWhiteSpace(t)).Distinct().OrderBy(t => t).ToList();

        var exactMatches = all.Where(c => MatchesFilter(c, filter)).ToList();

        var forSections = all.Where(c => MatchesFilter(c, filter, "section_and_type")).ToList();
        var sectionFacets = allSections
            .Select(s => new FacetOption(s, forSections.Count(c => c.Section.Equals(s, StringComparison.OrdinalIgnoreCase))))
            .ToList();

        var forGearTypes = all.Where(c => MatchesFilter(c, filter, "gearType")).ToList();
        var gearTypeFacets = allGearTypes
            .Select(gt => new FacetOption(gt, forGearTypes.Count(c => c.GearType.Equals(gt, StringComparison.OrdinalIgnoreCase))))
            .OrderByDescending(x => x.Count)
            .ThenBy(x => x.Value)
            .ToList();

        var forMakers = all.Where(c => MatchesFilter(c, filter, "makers")).ToList();
        var makerFacets = allMakers
            .Select(m => new FacetOption(m, forMakers.Count(c => c.Maker.Equals(m, StringComparison.OrdinalIgnoreCase))))
            .OrderByDescending(x => x.Count)
            .ThenBy(x => x.Value)
            .ToList();

        var forYears = all.Where(c => MatchesFilter(c, filter, "years")).ToList();
        var yearFacets = allYears
            .Select(y => new FacetOption(y.ToString(), forYears.Count(c => c.ReleaseYear == y)))
            .ToList();

        var forUsages = all.Where(c => MatchesFilter(c, filter, "usage")).ToList();
        var usageFacets = allUsages
            .Select(u => new FacetOption(u, forUsages.Count(c => c.UsageContext.Equals(u, StringComparison.OrdinalIgnoreCase))))
            .ToList();

        var selectedTags = (filter.Tags ?? []).Where(t => !string.IsNullOrWhiteSpace(t)).ToHashSet(StringComparer.OrdinalIgnoreCase);
        // теги работают по логике "И", поэтому считаем сколько товаров останется если докинуть этот тег к текущим
        var tagFacets = allTags
            .Select(t => new FacetOption(
                t,
                exactMatches.Count(c => c.Tags.Any(ct => ct.Equals(t, StringComparison.OrdinalIgnoreCase)))))
            .OrderByDescending(x => x.Count)
            .ThenBy(x => x.Value)
            .ToList();

        var forRating = all.Where(c => MatchesFilter(c, filter, "minRating")).ToList();
        int rating4Count = forRating.Count(c => c.AverageStars >= 4);
        int rating5Count = forRating.Count(c => c.AverageStars >= 5);

        int availableCount = all.Count(c => MatchesFilter(c, filter, "available") && !c.IsSoldOut);
        int clearanceCount = all.Count(c => MatchesFilter(c, filter, "clearance") && c.HasClearanceDiscount);
        int spotlightCount = all.Count(c => MatchesFilter(c, filter, "spotlight") && c.IsSpotlight);

        var (minBound, maxBound) = GetPriceBounds();

        return new ShowcaseFacetsResult(
            TotalCount: exactMatches.Count,
            Sections: sectionFacets,
            GearTypes: gearTypeFacets,
            Makers: makerFacets,
            Years: yearFacets,
            Usages: usageFacets,
            Tags: tagFacets,
            Rating4Count: rating4Count,
            Rating5Count: rating5Count,
            AvailableCount: availableCount,
            ClearanceCount: clearanceCount,
            SpotlightCount: spotlightCount,
            MinPriceBound: minBound,
            MaxPriceBound: maxBound
        );
    }

    public List<ShowcaseCardModel> QueryShowcase(ShowcaseFilter filter, string? ownerKey)
    {
        var cards = BuildAllCards(ownerKey)
            .Where(c => MatchesFilter(c, filter));

        cards = filter.Sort switch
        {
            "newest" => cards.OrderByDescending(c => c.ReleaseYear).ThenByDescending(c => c.Id),
            "price_asc" => cards.OrderBy(c => c.FinalPrice).ThenBy(c => c.Id),
            "price_desc" => cards.OrderByDescending(c => c.FinalPrice).ThenBy(c => c.Id),
            "rating" => cards.OrderByDescending(c => c.AverageStars).ThenByDescending(c => c.ReviewsTotal).ThenBy(c => c.Id),
            "reviews" => cards.OrderByDescending(c => c.ReviewsTotal).ThenByDescending(c => c.AverageStars).ThenBy(c => c.Id),
            "discount" => cards.OrderByDescending(c => c.HasClearanceDiscount).ThenByDescending(c => c.DiscountRate).ThenBy(c => c.FinalPrice),
            "name_asc" => cards.OrderBy(c => c.Title, StringComparer.OrdinalIgnoreCase),
            _ => cards.OrderByDescending(c => c.IsSpotlight).ThenBy(c => c.Id)
        };

        return cards.ToList();
    }

    public InstrumentDetailModel? GetDetails(int id, string? ownerKey)
    {
        var item = db.FindInstrument(id);
        if (item == null) return null;

        var reviews = db.ListInstrumentReviews(id);
        double avg = reviews.Count > 0 ? Math.Round(reviews.Average(r => r.Stars), 1) : 0;

        bool isFav = !string.IsNullOrEmpty(ownerKey) && db.ListBookmarkedIds(ownerKey).Contains(id);
        bool isCmp = !string.IsNullOrEmpty(ownerKey) && db.ListVersusIds(ownerKey).Contains(id);
        bool isLiked = !string.IsNullOrEmpty(ownerKey) && db.ListLikedIds(ownerKey).Contains(id);
        int likesCount = db.CountInstrumentLikes(id);
        bool isWatching = !string.IsNullOrEmpty(ownerKey) &&
                          db.ListRestockAlerts(ownerKey).Any(w => w.InstrumentId == id && !w.AlertDispatched);

        var sameType = !string.IsNullOrWhiteSpace(item.GearType)
            ? QueryShowcase(new ShowcaseFilter(GearType: item.GearType), ownerKey).Where(c => c.Id != id).ToList()
            : [];

        var sameSection = QueryShowcase(new ShowcaseFilter(Section: item.Section), ownerKey)
            .Where(c => c.Id != id && sameType.All(st => st.Id != c.Id))
            .ToList();

        var related = sameType.Concat(sameSection).Take(4).ToList();

        return new InstrumentDetailModel(item, reviews, avg, isFav, isCmp, isWatching, related, likesCount, isLiked);
    }

    public List<ShowcaseCardModel> GetByIds(IEnumerable<int> ids, string? ownerKey)
    {
        var favSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListBookmarkedIds(ownerKey).ToHashSet();
        var cmpSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListVersusIds(ownerKey).ToHashSet();
        var likedSet = string.IsNullOrEmpty(ownerKey) ? [] : db.ListLikedIds(ownerKey).ToHashSet();
        var likesCounts = db.GetAllLikesCounts();
        var reviews = db.ListAllReviews();
        var byId = db.ListInstruments().ToDictionary(i => i.Id);

        var result = new List<ShowcaseCardModel>();
        foreach (var id in ids)
        {
            if (!byId.TryGetValue(id, out var item)) continue;
            var itemReviews = reviews.Where(r => r.InstrumentId == id).ToList();
            double avg = itemReviews.Count > 0 ? Math.Round(itemReviews.Average(r => r.Stars), 1) : 0;
            int likes = likesCounts.GetValueOrDefault(id, 0);
            result.Add(ToCard(item, avg, itemReviews.Count, favSet.Contains(id), cmpSet.Contains(id), likes, likedSet.Contains(id)));
        }
        return result;
    }

    public static ShowcaseCardModel ToCard(
        InstrumentItem i,
        double avgStars,
        int reviewsTotal,
        bool isBookmarked,
        bool isInVersus,
        int likesCount = 0,
        bool isLiked = false) =>
        new(
            i.Id,
            i.Title,
            i.Maker,
            i.Section,
            i.GearType,
            i.UsageContext,
            i.OriginCountry,
            i.ReleaseYear,
            i.WarrantyMonths,
            i.Tags,
            i.Summary,
            i.BasePrice,
            i.FinalPrice,
            i.HasClearanceDiscount,
            i.DiscountRate,
            i.StockUnits,
            i.IsSoldOut,
            i.ArtworkPath,
            i.IsSpotlight,
            avgStars,
            reviewsTotal,
            isBookmarked,
            isInVersus,
            i.TechSpecs,
            likesCount,
            isLiked
        );
}
