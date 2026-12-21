using System.Globalization;
using System.Net.Mail;
using System.Security.Claims;
using Microsoft.AspNetCore.Antiforgery;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Controllers;

[ApiController]
[Route("api")]
public class StorefrontApiController(
    IAntiforgery antiforgery,
    IVaultDatabase db,
    CatalogService catalog,
    EngagementService engagement,
    SupportDeskService supportDesk,
    IHubContext<LoungeHub> hub,
    IQueryHandler<ListShowcaseQuery, ShowcaseListResultDto> listShowcaseHandler,
    IQueryHandler<GetOrderDetailsQuery, OrderDetailsDto?> orderDetailsHandler) : ControllerBase
{
    public record LoungeSendRequest(string Text, string? OrderReference, string? ParentEntryId);

    [HttpGet("showcase/search")]
    public IActionResult SearchShowcase([FromQuery] string? q)
    {
        if (string.IsNullOrWhiteSpace(q) || q.Trim().Length < 2)
            return Ok(Array.Empty<object>());

        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var results = catalog.QueryShowcase(new ShowcaseFilter(Search: q.Trim()), ownerKey)
            .Take(5)
            .Select(c => new
            {
                id = c.Id,
                title = c.Title,
                maker = c.Maker,
                section = c.Section,
                gearType = c.GearType,
                artworkPath = c.ArtworkPath,
                basePrice = c.BasePrice,
                finalPrice = c.FinalPrice,
                hasClearanceDiscount = c.HasClearanceDiscount,
                isSoldOut = c.IsSoldOut
            });

        return Ok(results);
    }

    [HttpGet("showcase/items")]
    public async Task<IActionResult> QueryItems()
    {
        var filter = ParseShowcaseFilter(Request.Query);
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var dto = await listShowcaseHandler.HandleAsync(new ListShowcaseQuery(filter, ownerKey));
        return Ok(dto);
    }

    [HttpGet("showcase/filter-count")]
    public IActionResult GetFilterCount()
    {
        var filter = ParseShowcaseFilter(Request.Query);
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        int count = catalog.QueryShowcase(filter, ownerKey).Count;
        return Ok(new { count });
    }

    [HttpGet("showcase/facets")]
    public IActionResult GetFacets()
    {
        var filter = ParseShowcaseFilter(Request.Query);
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var facets = catalog.ComputeCrossFacets(filter, ownerKey);
        return Ok(facets);
    }

    [HttpGet("showcase/batch")]
    public IActionResult GetBatch([FromQuery] string? ids)
    {
        if (string.IsNullOrWhiteSpace(ids))
            return Ok(Array.Empty<object>());

        var parsed = ids.Split(',', StringSplitOptions.RemoveEmptyEntries)
            .Select(s => int.TryParse(s.Trim(), out var v) ? v : 0)
            .Where(v => v > 0)
            .Distinct()
            .Take(8)
            .ToList();

        if (parsed.Count == 0)
            return Ok(Array.Empty<object>());

        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var cards = catalog.GetByIds(parsed, ownerKey)
            .Select(c => new
            {
                id = c.Id,
                title = c.Title,
                section = c.Section,
                artworkPath = c.ArtworkPath,
                basePrice = c.BasePrice,
                finalPrice = c.FinalPrice,
                hasClearanceDiscount = c.HasClearanceDiscount,
                isSoldOut = c.IsSoldOut,
                averageStars = c.AverageStars,
                likesCount = c.LikesCount,
                isLiked = c.IsLiked
            });

        return Ok(cards);
    }

    [HttpPost("showcase/like")]
    public async Task<IActionResult> ToggleLike([FromForm] int? id)
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });
        if (!id.HasValue || db.FindInstrument(id.Value) == null)
            return BadRequest(new { ok = false, message = "Товар не найден." });

        // переключение лайка сразу возвращает новое общее количество для обновления на клиенте
        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var (liked, totalLikes) = db.ToggleLike(ownerKey, id.Value);
        return Ok(new { ok = true, liked, likesCount = totalLikes });
    }

    [HttpPost("showcase/bookmark")]
    public async Task<IActionResult> ToggleBookmark([FromForm] int? id)
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });
        if (!id.HasValue) return BadRequest(new { ok = false });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        bool active = db.ToggleBookmark(ownerKey, id.Value);
        int total = engagement.GetBookmarks(ownerKey).Count;
        return Ok(new { ok = true, active, total });
    }

    [HttpPost("showcase/versus")]
    public async Task<IActionResult> ToggleVersus([FromForm] int? id)
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });
        if (!id.HasValue) return BadRequest(new { ok = false });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var res = db.ToggleVersusGrouped(ownerKey, id.Value);
        return Ok(new
        {
            ok = res.Ok,
            active = res.Active,
            targetGearType = res.TargetGearType,
            groupCount = res.GroupCount,
            total = res.TotalCount,
            currentIds = res.AllComparedIds,
            groupIds = res.GroupIds,
            message = res.Message
        });
    }

    [HttpPost("showcase/versus/clear-group")]
    public async Task<IActionResult> ClearVersusGroup([FromForm] string? gearType)
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        db.ClearVersusGroup(ownerKey, gearType ?? string.Empty);
        var remaining = db.ListVersusIds(ownerKey);
        return Ok(new { ok = true, total = remaining.Count, currentIds = remaining });
    }

    [HttpPost("showcase/versus/clear")]
    public async Task<IActionResult> ClearVersus()
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        db.ClearVersus(ownerKey);
        return Ok(new { ok = true, total = 0, currentIds = Array.Empty<int>() });
    }

    [HttpPost("showcase/waitlist")]
    public async Task<IActionResult> SubscribeWaitlist([FromForm] int? id, [FromForm] string? email)
    {
        if (!await ValidateCsrfAsync())
            return BadRequest(new { ok = false, message = "Ошибка безопасности CSRF." });
        if (!id.HasValue)
            return BadRequest(new { ok = false, message = "Некорректный товар." });

        var rawEmail = email ?? string.Empty;
        var claimEmail = User.FindFirstValue(ClaimTypes.Email);
        var resolvedEmail = !string.IsNullOrWhiteSpace(rawEmail)
            ? rawEmail.Trim()
            : (!string.IsNullOrWhiteSpace(claimEmail) ? claimEmail : "guest@soundvault.local");

        if (!string.IsNullOrWhiteSpace(rawEmail) && !MailAddress.TryCreate(resolvedEmail, out _))
        {
            return Ok(new { ok = false, message = "Укажите корректный Email для оповещения." });
        }

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        bool created = db.SubscribeRestockAlert(ownerKey, resolvedEmail, id.Value);
        return Ok(new
        {
            ok = true,
            created,
            message = created
                ? $"Мы пришлём уведомление на {resolvedEmail}, как только позиция поступит в шоурум!"
                : "Вы уже подписаны на уведомление об этой позиции."
        });
    }

    [HttpGet("orders/{id}")]
    public async Task<IActionResult> GetOrderDetails(string id)
    {
        var actorKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        bool isStaff = VisitorIdentityResolver.IsStaff(User);
        var dto = await orderDetailsHandler.HandleAsync(new GetOrderDetailsQuery(id, actorKey, isStaff));
        if (dto == null) return NotFound(new { ok = false, message = "Заказ не найден или нет доступа." });
        return Ok(dto);
    }

    [HttpGet("alerts/unread-count")]
    public IActionResult UnreadAlertsCount()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        int count = string.IsNullOrEmpty(ownerKey) ? 0 : db.ListAlerts(ownerKey).Count(a => !a.Seen);
        return Ok(new { count });
    }

    [HttpPost("alerts/read")]
    public async Task<IActionResult> MarkAlertRead([FromForm] string? id)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        db.MarkAlertSeen(ownerKey, id ?? string.Empty);
        int unread = db.ListAlerts(ownerKey).Count(a => !a.Seen);
        return Ok(new { ok = true, unread });
    }

    [HttpPost("lounge/send")]
    public async Task<IActionResult> SendLoungeMessage([FromBody] LoungeSendRequest body)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });
        if (string.IsNullOrWhiteSpace(body.Text) || body.Text.Length > 1000)
            return BadRequest(new { ok = false, message = "Сообщение должно быть от 1 до 1000 символов." });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var name = VisitorIdentityResolver.ResolveDisplayName(HttpContext);
        var role = VisitorIdentityResolver.ResolveRole(HttpContext);

        var entry = supportDesk.PostMessage(ownerKey, name, role, body.Text, body.OrderReference, body.ParentEntryId);
        var dto = new
        {
            id = entry.Id,
            authorName = entry.AuthorName,
            authorRole = entry.AuthorRole,
            roleLabel = VaultRoles.ToDisplayName(entry.AuthorRole),
            text = entry.Text,
            orderReference = entry.OrderReference,
            isOrderTicket = entry.IsOrderTicket,
            isClosed = entry.IsClosed,
            parentEntryId = entry.ParentEntryId,
            parentAuthor = entry.ParentAuthor,
            parentSnippet = entry.ParentSnippet,
            time = entry.SentAt.ToLocalTime().ToString("HH:mm")
        };

        var groups = supportDesk.ResolveTicketTargetGroups(entry);
        if (groups != null)
            await hub.Clients.Groups(groups).SendAsync("MessagePosted", dto);
        else
            await hub.Clients.All.SendAsync("MessagePosted", dto);

        return Ok(new { ok = true, entry = dto });
    }

    [HttpPost("lounge/delete")]
    public async Task<IActionResult> DeleteLoungeMessage([FromForm] string? id)
    {
        if (!VisitorIdentityResolver.IsStaff(User)) return Forbid();
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });

        var entryId = id ?? string.Empty;
        var existing = db.FindDialogEntry(entryId);
        var groups = existing != null ? supportDesk.ResolveTicketTargetGroups(existing) : null;

        bool removed = db.RemoveDialogEntry(entryId);
        if (removed)
        {
            if (groups != null)
                await hub.Clients.Groups(groups).SendAsync("MessageRemoved", entryId);
            else
                await hub.Clients.All.SendAsync("MessageRemoved", entryId);
        }
        return Ok(new { ok = removed });
    }

    [HttpPost("lounge/resolve")]
    public async Task<IActionResult> ResolveLoungeTicket([FromForm] string? id, [FromForm] bool isClosed)
    {
        if (!VisitorIdentityResolver.IsStaff(User)) return Forbid();
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });

        var entryId = id ?? string.Empty;
        var existing = db.FindDialogEntry(entryId);
        var groups = existing != null ? supportDesk.ResolveTicketTargetGroups(existing) : null;

        bool updated = db.SetDialogTicketClosed(entryId, isClosed);
        if (updated)
        {
            if (groups != null)
                await hub.Clients.Groups(groups).SendAsync("TicketStateChanged", new { id = entryId, isClosed });
            else
                await hub.Clients.All.SendAsync("TicketStateChanged", new { id = entryId, isClosed });
        }
        return Ok(new { ok = updated, isClosed });
    }

    private static ShowcaseFilter ParseShowcaseFilter(IQueryCollection q)
    {
        var years = q["years"].OfType<string>()
            .Select(s => int.TryParse(s, out var y) ? y : 0)
            .Where(y => y > 0)
            .Distinct()
            .ToArray();

        return new ShowcaseFilter(
            Section: q["section"].FirstOrDefault(),
            GearType: q["gearType"].FirstOrDefault(),
            Maker: q["maker"].FirstOrDefault(),
            Makers: q["makers"].OfType<string>().ToArray(),
            Search: q["search"].FirstOrDefault(),
            Sort: q["sort"].FirstOrDefault(),
            OnlyClearance: string.Equals(q["clearance"].FirstOrDefault(), "true", StringComparison.OrdinalIgnoreCase),
            OnlyAvailable: string.Equals(q["available"].FirstOrDefault(), "true", StringComparison.OrdinalIgnoreCase),
            OnlySpotlight: string.Equals(q["spotlight"].FirstOrDefault(), "true", StringComparison.OrdinalIgnoreCase),
            MinRating: int.TryParse(q["minRating"].FirstOrDefault(), out var r) ? r : null,
            Usage: q["usage"].FirstOrDefault(),
            Tags: q["tags"].OfType<string>().ToArray(),
            Years: years,
            MinPrice: decimal.TryParse(q["minPrice"].FirstOrDefault(), NumberStyles.Any, CultureInfo.InvariantCulture, out var minP) ? minP : null,
            MaxPrice: decimal.TryParse(q["maxPrice"].FirstOrDefault(), NumberStyles.Any, CultureInfo.InvariantCulture, out var maxP) ? maxP : null
        );
    }

    private async Task<bool> ValidateCsrfAsync()
    {
        try
        {
            await antiforgery.ValidateRequestAsync(HttpContext);
            return true;
        }
        catch (AntiforgeryValidationException)
        {
            return false;
        }
    }
}
