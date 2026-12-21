using System.Globalization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;

namespace SoundVault.Web.Pages;

public class IndexModel(
    CatalogService catalog,
    IQueryHandler<ListShowcaseQuery, ShowcaseListResultDto> listShowcaseHandler) : PageModel
{
    public List<ShowcaseCardModel> Items { get; private set; } = [];
    public List<string> Sections { get; private set; } = [];
    public Dictionary<string, int> SectionCounts { get; private set; } = [];
    public ShowcaseFacetsResult Facets { get; private set; } = null!;
    public decimal PriceMinBound { get; private set; }
    public decimal PriceMaxBound { get; private set; }
    public int AllCatalogCount { get; private set; }
    public int ClearanceCount { get; private set; }

    [BindProperty(SupportsGet = true)] public string? Section { get; set; }
    [BindProperty(SupportsGet = true)] public string? GearType { get; set; }
    [BindProperty(SupportsGet = true)] public string? Maker { get; set; }
    [BindProperty(SupportsGet = true)] public string[]? Makers { get; set; }
    [BindProperty(SupportsGet = true)] public int[]? Years { get; set; }
    [BindProperty(SupportsGet = true)] public string? Search { get; set; }
    [BindProperty(SupportsGet = true)] public string? Sort { get; set; }
    [BindProperty(SupportsGet = true)] public bool Clearance { get; set; }
    [BindProperty(SupportsGet = true)] public bool Available { get; set; }
    [BindProperty(SupportsGet = true)] public bool Spotlight { get; set; }
    [BindProperty(SupportsGet = true)] public int? MinRating { get; set; }
    [BindProperty(SupportsGet = true)] public string? Usage { get; set; }
    [BindProperty(SupportsGet = true)] public string[]? Tags { get; set; }
    [BindProperty(SupportsGet = true)] public decimal? MinPrice { get; set; }
    [BindProperty(SupportsGet = true)] public decimal? MaxPrice { get; set; }
    [BindProperty(SupportsGet = true)] public int PageNum { get; set; } = 1;

    public int TotalFiltered { get; private set; }
    public int TotalPages { get; private set; }
    public HashSet<string> SelectedMakers { get; private set; } = new(StringComparer.OrdinalIgnoreCase);
    public HashSet<string> SelectedTags { get; private set; } = new(StringComparer.OrdinalIgnoreCase);
    public HashSet<int> SelectedYears { get; private set; } = [];

    public int ActiveFilterCount
    {
        get
        {
            int count = 0;
            if (!string.IsNullOrWhiteSpace(Section) && Section != "Все") count++;
            if (!string.IsNullOrWhiteSpace(GearType) && GearType != "Все") count++;
            count += SelectedMakers.Count;
            count += SelectedYears.Count;
            if (MinPrice.HasValue || MaxPrice.HasValue) count++;
            if (Available) count++;
            if (Clearance) count++;
            if (Spotlight) count++;
            if (MinRating.HasValue && MinRating.Value > 0) count++;
            if (!string.IsNullOrWhiteSpace(Usage) && Usage != "Все") count++;
            count += SelectedTags.Count;
            return count;
        }
    }

    public async Task OnGetAsync()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        Sections = catalog.GetSections();
        SectionCounts = catalog.GetSectionCounts();
        AllCatalogCount = SectionCounts.Values.Sum();
        ClearanceCount = catalog.QueryShowcase(new ShowcaseFilter(OnlyClearance: true), ownerKey).Count;
        (PriceMinBound, PriceMaxBound) = catalog.GetPriceBounds();

        if (Makers != null)
        {
            foreach (var m in Makers.Where(x => !string.IsNullOrWhiteSpace(x) && x != "Все"))
                SelectedMakers.Add(m);
        }
        if (SelectedMakers.Count == 0 && !string.IsNullOrWhiteSpace(Maker) && Maker != "Все")
        {
            SelectedMakers.Add(Maker);
        }

        if (Tags != null)
        {
            foreach (var t in Tags.Where(x => !string.IsNullOrWhiteSpace(x)))
                SelectedTags.Add(t);
        }

        if (Years != null)
        {
            foreach (var y in Years.Where(x => x > 0))
                SelectedYears.Add(y);
        }

        var filter = new ShowcaseFilter(
            Section: Section,
            GearType: GearType,
            Maker: Maker,
            Makers: SelectedMakers.ToArray(),
            Search: Search,
            Sort: Sort,
            OnlyClearance: Clearance,
            OnlyAvailable: Available,
            OnlySpotlight: Spotlight,
            MinRating: MinRating,
            Usage: Usage,
            Tags: SelectedTags.ToArray(),
            Years: SelectedYears.ToArray(),
            MinPrice: MinPrice,
            MaxPrice: MaxPrice
        );

        var queryResult = await listShowcaseHandler.HandleAsync(new ListShowcaseQuery(filter, ownerKey));
        Facets = queryResult.Facets;
        var all = queryResult.Items;

        const int pageSize = 12;
        TotalFiltered = all.Count;
        TotalPages = Math.Max(1, (int)Math.Ceiling(TotalFiltered / (double)pageSize));
        PageNum = Math.Clamp(PageNum, 1, TotalPages);
        Items = all.Skip((PageNum - 1) * pageSize).Take(pageSize).ToList();
    }

    public string BuildFilterUrl(
        string? section = null,
        bool clearSection = false,
        string? gearType = null,
        bool clearGearType = false,
        bool clearSearch = false,
        bool? clearance = null,
        bool? available = null,
        bool? spotlight = null,
        int? minRating = null,
        bool clearRating = false,
        string? usage = null,
        bool clearUsage = false,
        string? removeMaker = null,
        string? removeTag = null,
        int? removeYear = null,
        bool clearPrice = false,
        int? pageNum = null)
    {
        var parts = new List<string>();
        void Add(string key, string? val)
        {
            if (!string.IsNullOrWhiteSpace(val))
                parts.Add($"{key}={Uri.EscapeDataString(val)}");
        }

        var sec = clearSection ? null : (section ?? Section);
        var gt = clearGearType ? null : (gearType ?? GearType);
        var q = clearSearch ? null : Search;
        var clr = clearance ?? Clearance;
        var avl = available ?? Available;
        var spt = spotlight ?? Spotlight;
        var rat = clearRating ? null : (minRating ?? MinRating);
        var usg = clearUsage ? null : (usage ?? Usage);

        Add("section", sec);
        Add("gearType", gt);
        Add("search", q);
        Add("sort", Sort);
        if (clr) parts.Add("clearance=true");
        if (avl) parts.Add("available=true");
        if (spt) parts.Add("spotlight=true");
        if (rat.HasValue && rat.Value > 0) parts.Add($"minRating={rat.Value}");
        Add("usage", usg);

        foreach (var m in SelectedMakers)
        {
            if (!string.Equals(m, removeMaker, StringComparison.OrdinalIgnoreCase))
                Add("makers", m);
        }

        foreach (var y in SelectedYears.OrderByDescending(x => x))
        {
            if (!removeYear.HasValue || y != removeYear.Value)
                parts.Add($"years={y}");
        }

        foreach (var t in SelectedTags)
        {
            if (!string.Equals(t, removeTag, StringComparison.OrdinalIgnoreCase))
                Add("tags", t);
        }

        if (!clearPrice)
        {
            if (MinPrice.HasValue) Add("minPrice", MinPrice.Value.ToString("0.##", CultureInfo.InvariantCulture));
            if (MaxPrice.HasValue) Add("maxPrice", MaxPrice.Value.ToString("0.##", CultureInfo.InvariantCulture));
        }

        if (pageNum.HasValue && pageNum.Value > 1)
        {
            parts.Add($"pageNum={pageNum.Value}");
        }

        return parts.Count == 0 ? "/" : "/?" + string.Join("&", parts);
    }
}
