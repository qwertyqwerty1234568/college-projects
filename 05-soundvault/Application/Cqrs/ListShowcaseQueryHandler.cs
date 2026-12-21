using SoundVault.Web.Domain;

namespace SoundVault.Web.Application.Cqrs;

public record ListShowcaseQuery(ShowcaseFilter Filter, string? OwnerKey);

public record ShowcaseListResultDto(
    List<ShowcaseCardModel> Items,
    ShowcaseFacetsResult Facets,
    int TotalCount
);

public class ListShowcaseQueryHandler(CatalogService catalog)
    : IQueryHandler<ListShowcaseQuery, ShowcaseListResultDto>
{
    public Task<ShowcaseListResultDto> HandleAsync(
        ListShowcaseQuery query,
        CancellationToken cancellationToken = default)
    {
        var items = catalog.QueryShowcase(query.Filter, query.OwnerKey);
        var facets = catalog.ComputeCrossFacets(query.Filter, query.OwnerKey);
        return Task.FromResult(new ShowcaseListResultDto(items, facets, items.Count));
    }
}
