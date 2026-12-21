using Microsoft.AspNetCore.Mvc;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;

namespace SoundVault.Web.Controllers;

public class CatalogController(
    IQueryHandler<ListShowcaseQuery, ShowcaseListResultDto> listShowcaseHandler,
    CatalogService catalog) : Controller
{
    [HttpGet("/Catalog")]
    public async Task<IActionResult> Index(string? section = null, string? gearType = null, string? search = null)
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var filter = new ShowcaseFilter(Section: section, GearType: gearType, Search: search);
        var result = await listShowcaseHandler.HandleAsync(new ListShowcaseQuery(filter, ownerKey));

        ViewBag.SelectedSection = section ?? "Все";
        ViewBag.SelectedGearType = gearType ?? "Все";
        ViewBag.Search = search ?? string.Empty;
        ViewBag.Sections = catalog.GetSections();
        return View(result);
    }

    [HttpGet("/Catalog/Details/{id:int}")]
    public IActionResult Details(int id)
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var detail = catalog.GetDetails(id, ownerKey);
        if (detail == null) return NotFound("Инструмент не найден");
        return View(detail);
    }
}
