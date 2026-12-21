using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application;

public class EngagementService(IVaultDatabase db, CatalogService catalog)
{
    public List<ShowcaseCardModel> GetBookmarks(string ownerKey)
    {
        var ids = db.ListBookmarkedIds(ownerKey);
        return catalog.GetByIds(ids, ownerKey);
    }

    public List<ShowcaseCardModel> GetVersusList(string ownerKey)
    {
        var ids = db.ListVersusIds(ownerKey);
        return catalog.GetByIds(ids, ownerKey);
    }

    public VersusStateModel GetVersusState(string ownerKey, string? requestedGroup = null)
    {
        var groupsMap = db.ListVersusGroups(ownerKey);
        if (groupsMap.Count == 0) return new VersusStateModel([], null);

        var groups = new List<VersusGroupModel>();
        foreach (var kv in groupsMap)
        {
            var items = catalog.GetByIds(kv.Value, ownerKey);
            if (items.Count == 0) continue;

            var existingIds = items.Select(x => x.Id).ToHashSet();
            var suggestions = catalog.QueryShowcase(new ShowcaseFilter(GearType: kv.Key), ownerKey)
                .Where(x => !existingIds.Contains(x.Id))
                .Take(4)
                .ToList();

            groups.Add(new VersusGroupModel(kv.Key, items, suggestions));
        }

        if (groups.Count == 0) return new VersusStateModel([], null);

        string activeGroup = !string.IsNullOrWhiteSpace(requestedGroup) &&
                             groups.Any(g => g.GearType.Equals(requestedGroup, StringComparison.OrdinalIgnoreCase))
            ? groups.First(g => g.GearType.Equals(requestedGroup, StringComparison.OrdinalIgnoreCase)).GearType
            : groups[0].GearType;

        return new VersusStateModel(groups, activeGroup);
    }

    public List<ShowcaseCardModel> GetRestockWatchlist(string ownerKey)
    {
        var ids = db.ListRestockAlerts(ownerKey).Select(w => w.InstrumentId).Distinct();
        return catalog.GetByIds(ids, ownerKey);
    }

    public List<ReviewModerationModel> GetModerationReviews(string? filter = "all")
    {
        var reviews = db.ListAllReviews();
        var titleById = db.ListInstruments().ToDictionary(i => i.Id, i => i.Title);

        var filtered = filter switch
        {
            "unanswered" => reviews.Where(r => string.IsNullOrEmpty(r.StudioResponse)),
            "answered" => reviews.Where(r => !string.IsNullOrEmpty(r.StudioResponse)),
            "low_rating" => reviews.Where(r => r.Stars <= 3),
            _ => reviews
        };

        return filtered.Select(r => new ReviewModerationModel(
            r.Id,
            r.InstrumentId,
            titleById.TryGetValue(r.InstrumentId, out var t) ? t : $"Инструмент #{r.InstrumentId}",
            r.AuthorName,
            r.Stars,
            r.Body,
            r.PublishedAt,
            r.StudioResponse,
            r.ResponderName,
            r.RespondedAt
        )).ToList();
    }
}
