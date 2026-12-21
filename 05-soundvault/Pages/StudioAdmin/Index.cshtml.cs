using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.StudioAdmin;

[Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
public class IndexModel(IVaultDatabase db, EngagementService engagement, AccountAccessService access) : PageModel
{
    public List<VaultOrder> Orders { get; private set; } = [];
    public List<InstrumentItem> Instruments { get; private set; } = [];
    public List<AccountSummaryModel> Accounts { get; private set; } = [];
    public List<ReviewModerationModel> Reviews { get; private set; } = [];
    public List<SupportDialogEntry> SupportEntries { get; private set; } = [];

    public decimal TotalRevenue { get; private set; }
    public decimal AvgOrder { get; private set; }
    public int PendingCount { get; private set; }
    public int LowStockCount { get; private set; }
    public int UnansweredReviewsCount { get; private set; }
    public int OpenTicketsCount { get; private set; }

    public List<string> DailyLabels { get; private set; } = [];
    public List<decimal> DailyRevenue { get; private set; } = [];
    public List<int> DailyCounts { get; private set; } = [];
    public List<string> SectionLabels { get; private set; } = [];
    public List<decimal> SectionRevenue { get; private set; } = [];

    public void OnGet()
    {
        Orders = db.ListAllOrders();
        Instruments = db.ListInstruments();
        Accounts = access.ListAccountSummaries();
        Reviews = engagement.GetModerationReviews("all");
        SupportEntries = db.ListDialogEntries(ticketsOnly: true);

        var activeOrders = Orders.Where(o => o.CurrentStage != OrderStage.Cancelled).ToList();
        TotalRevenue = activeOrders.Sum(o => o.GrandTotal);
        AvgOrder = activeOrders.Count > 0 ? Math.Round(activeOrders.Average(o => o.GrandTotal), 0) : 0m;
        PendingCount = Orders.Count(o => o.CurrentStage == OrderStage.Created || o.CurrentStage == OrderStage.Confirmed);
        LowStockCount = Instruments.Count(i => i.StockUnits < 3);
        UnansweredReviewsCount = Reviews.Count(r => string.IsNullOrEmpty(r.StudioResponse));
        OpenTicketsCount = SupportEntries.Count(t => !t.IsClosed);

        var today = DateTime.Now.Date;
        for (int i = 9; i >= 0; i--)
        {
            var day = today.AddDays(-i);
            var dayOrders = activeOrders.Where(o => o.PlacedAt.ToLocalTime().Date == day).ToList();
            DailyLabels.Add(day.ToString("dd.MM"));
            DailyRevenue.Add(dayOrders.Sum(o => o.GrandTotal));
            DailyCounts.Add(dayOrders.Count);
        }

        var secMap = Instruments.ToDictionary(i => i.Id, i => i.Section);
        var bySection = activeOrders
            .SelectMany(o => o.Lines)
            .GroupBy(l => secMap.TryGetValue(l.InstrumentId, out var sec) ? sec : "Прочее")
            .Select(g => new { Section = g.Key, Sum = g.Sum(x => x.LineTotal) })
            .OrderByDescending(x => x.Sum)
            .ToList();

        SectionLabels = bySection.Select(x => x.Section).ToList();
        SectionRevenue = bySection.Select(x => x.Sum).ToList();
    }
}
