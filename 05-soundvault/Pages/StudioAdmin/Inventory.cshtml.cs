using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.StudioAdmin;

[Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
public class InventoryModel(
    IVaultDatabase db,
    IWebHostEnvironment env,
    ICommandHandler<UpdateInstrumentCommand, InstrumentMutationOutcome> updateInstrumentHandler) : PageModel
{
    public List<InstrumentItem> Instruments { get; private set; } = [];
    public List<string> Sections { get; private set; } = [];
    public List<string> Artworks { get; private set; } = [];
    public int TotalCount { get; private set; }
    public int LowStockCount { get; private set; }
    public int SoldOutCount { get; private set; }

    [BindProperty(SupportsGet = true)] public string? Search { get; set; }
    [BindProperty(SupportsGet = true)] public string? Section { get; set; }
    [BindProperty(SupportsGet = true)] public string? StockFilter { get; set; } = "all";

    public void OnGet()
    {
        var all = db.ListInstruments();
        TotalCount = all.Count;
        LowStockCount = all.Count(i => i.HasClearanceDiscount);
        SoldOutCount = all.Count(i => i.IsSoldOut);
        Sections = all.Select(i => i.Section).Distinct().OrderBy(s => s).ToList();

        var dir = Path.Combine(env.WebRootPath, "assets", "gear");
        Artworks = Directory.Exists(dir)
            ? Directory.GetFiles(dir).Select(f => "/assets/gear/" + Path.GetFileName(f)).OrderBy(x => x).ToList()
            : [];

        var filtered = all.AsEnumerable();
        if (!string.IsNullOrWhiteSpace(Search))
        {
            var q = Search.Trim();
            filtered = filtered.Where(i =>
                i.Title.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                i.Maker.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                i.Id.ToString() == q);
        }
        if (!string.IsNullOrWhiteSpace(Section) && Section != "Все")
        {
            filtered = filtered.Where(i => i.Section.Equals(Section, StringComparison.OrdinalIgnoreCase));
        }
        filtered = StockFilter switch
        {
            "low_stock" => filtered.Where(i => i.HasClearanceDiscount),
            "sold_out" => filtered.Where(i => i.IsSoldOut),
            "in_stock" => filtered.Where(i => i.StockUnits >= 3),
            _ => filtered
        };

        Instruments = filtered.ToList();
    }

    public async Task<IActionResult> OnPostSetStockAsync(int id, int stock, string? search, string? section, string? stockFilter)
    {
        var existing = db.FindInstrument(id);
        if (existing == null)
        {
            TempData["VaultError"] = "Инструмент не найден.";
            return RedirectToPage(new { search, section, stockFilter });
        }

        var outcome = await updateInstrumentHandler.HandleAsync(new UpdateInstrumentCommand(
            Id: id,
            Title: existing.Title,
            Maker: existing.Maker,
            Section: existing.Section,
            GearType: existing.GearType,
            UsageContext: existing.UsageContext,
            OriginCountry: existing.OriginCountry,
            ReleaseYear: existing.ReleaseYear,
            WarrantyMonths: existing.WarrantyMonths,
            Tags: existing.Tags,
            Summary: existing.Summary,
            EditorialNotes: existing.EditorialNotes,
            BasePrice: existing.BasePrice,
            StockUnits: Math.Max(0, stock),
            ArtworkPath: existing.ArtworkPath,
            IsSpotlight: existing.IsSpotlight,
            TechSpecs: existing.TechSpecs));

        if (!outcome.Ok || outcome.Item == null)
        {
            TempData["VaultError"] = outcome.ErrorText ?? "Не удалось обновить остаток.";
            return RedirectToPage(new { search, section, stockFilter });
        }

        var extra = outcome.Item.HasClearanceDiscount ? " (Авто-уценка −30% активна!)" : "";
        TempData["VaultSuccess"] = $"Остаток обновлён: {outcome.Item.StockUnits} шт.{extra}";
        return RedirectToPage(new { search, section, stockFilter });
    }

    public IActionResult OnPostCreate(
        string title, string maker, string section, string gearType, string? usageContext, string? originCountry,
        int releaseYear, int warrantyMonths, string? tagsText,
        string summary, string? editorialNotes,
        decimal basePrice, int stockUnits, string artworkPath, bool isSpotlight, string? specsText)
    {
        if (!User.IsInRole(VaultRoles.Director)) return Forbid();
        if (string.IsNullOrWhiteSpace(title) || basePrice <= 0)
        {
            TempData["VaultError"] = "Заполните название и цену инструмента.";
            return RedirectToPage();
        }

        var created = db.InsertInstrument(new InstrumentItem
        {
            Title = title.Trim(),
            Maker = string.IsNullOrWhiteSpace(maker) ? "SoundVault" : maker.Trim(),
            Section = string.IsNullOrWhiteSpace(section) ? "Студийные мониторы и аудио" : section.Trim(),
            GearType = string.IsNullOrWhiteSpace(gearType) ? "Электрогитары" : gearType.Trim(),
            UsageContext = string.IsNullOrWhiteSpace(usageContext) ? "Студия" : usageContext.Trim(),
            OriginCountry = string.IsNullOrWhiteSpace(originCountry) ? "" : originCountry.Trim(),
            ReleaseYear = releaseYear > 1900 ? releaseYear : DateTime.UtcNow.Year,
            WarrantyMonths = warrantyMonths > 0 ? warrantyMonths : 24,
            Tags = ParseTags(tagsText),
            Summary = summary.Trim(),
            EditorialNotes = string.IsNullOrWhiteSpace(editorialNotes) ? summary.Trim() : editorialNotes.Trim(),
            BasePrice = basePrice,
            StockUnits = Math.Max(0, stockUnits),
            ArtworkPath = string.IsNullOrWhiteSpace(artworkPath) ? "/assets/gear/fender-strat-61.png" : artworkPath.Trim(),
            IsSpotlight = isSpotlight,
            TechSpecs = ParseSpecs(specsText)
        });

        TempData["VaultSuccess"] = $"Инструмент «{created.Title}» добавлен (ID #{created.Id}).";
        return RedirectToPage();
    }

    public async Task<IActionResult> OnPostEditAsync(
        int id, string title, string maker, string section, string gearType, string? usageContext, string? originCountry,
        int releaseYear, int warrantyMonths, string? tagsText,
        string summary, string? editorialNotes,
        decimal basePrice, int stockUnits, string artworkPath, bool isSpotlight, string? specsText)
    {
        if (!User.IsInRole(VaultRoles.Director)) return Forbid();
        var existing = db.FindInstrument(id);
        if (existing == null)
        {
            TempData["VaultError"] = "Инструмент не найден.";
            return RedirectToPage();
        }

        var outcome = await updateInstrumentHandler.HandleAsync(new UpdateInstrumentCommand(
            Id: id,
            Title: title,
            Maker: maker,
            Section: section,
            GearType: gearType,
            UsageContext: usageContext,
            OriginCountry: originCountry,
            ReleaseYear: releaseYear,
            WarrantyMonths: warrantyMonths,
            Tags: tagsText == null ? null : ParseTags(tagsText),
            Summary: summary,
            EditorialNotes: editorialNotes,
            BasePrice: basePrice > 0 ? basePrice : existing.BasePrice,
            StockUnits: Math.Max(0, stockUnits),
            ArtworkPath: artworkPath,
            IsSpotlight: isSpotlight,
            TechSpecs: specsText == null ? null : ParseSpecs(specsText)));

        if (!outcome.Ok)
        {
            TempData["VaultError"] = outcome.ErrorText ?? "Ошибка обновления карточки.";
            return RedirectToPage();
        }

        TempData["VaultSuccess"] = $"Карточка «{title.Trim()}» обновлена.";
        return RedirectToPage();
    }

    public IActionResult OnPostDelete(int id)
    {
        if (!User.IsInRole(VaultRoles.Director)) return Forbid();
        if (db.RemoveInstrument(id))
            TempData["VaultSuccess"] = "Позиция удалена со склада.";
        else
            TempData["VaultError"] = "Не удалось удалить позицию.";
        return RedirectToPage();
    }

    private static List<string> ParseTags(string? raw) =>
        string.IsNullOrWhiteSpace(raw)
            ? []
            : raw.Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries).Distinct().ToList();

    private static Dictionary<string, string> ParseSpecs(string? raw)
    {
        var dict = new Dictionary<string, string>();
        if (string.IsNullOrWhiteSpace(raw)) return dict;
        foreach (var line in raw.Split(['\r', '\n'], StringSplitOptions.RemoveEmptyEntries))
        {
            int idx = line.IndexOf(':');
            if (idx > 0 && idx < line.Length - 1)
            {
                dict[line[..idx].Trim()] = line[(idx + 1)..].Trim();
            }
        }
        return dict;
    }
}
