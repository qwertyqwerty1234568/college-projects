using System.Security.Claims;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Hubs;

public class LoungeHub(SupportDeskService supportDesk, IVaultDatabase db) : Hub
{
    private string? ResolveConnectionOwnerKey()
    {
        if (Context.User?.Identity?.IsAuthenticated == true)
        {
            var id = Context.User.FindFirstValue(ClaimTypes.NameIdentifier);
            if (!string.IsNullOrEmpty(id)) return id;
        }

        var visitorCookie = Context.GetHttpContext()?.Request.Cookies[VisitorIdentityResolver.VisitorCookieName];
        return !string.IsNullOrWhiteSpace(visitorCookie) ? visitorCookie : null;
    }

    public override async Task OnConnectedAsync()
    {
        // раскидываем по группам: личная по ключу юзера и общая для сотрудников
        var ownerKey = ResolveConnectionOwnerKey();
        if (!string.IsNullOrEmpty(ownerKey))
        {
            await Groups.AddToGroupAsync(Context.ConnectionId, $"owner_{ownerKey}");
        }

        if (Context.User != null && VisitorIdentityResolver.IsStaff(Context.User))
        {
            await Groups.AddToGroupAsync(Context.ConnectionId, "SoundVaultStaff");
        }

        await base.OnConnectedAsync();
    }

    public async Task PostMessage(string senderAlias, string text, string? orderRef = null, string? parentId = null)
    {
        if (string.IsNullOrWhiteSpace(text) || text.Length > 1000) return;

        string verifiedName;
        string verifiedRole;
        if (Context.User?.Identity?.IsAuthenticated == true)
        {
            verifiedName = Context.User.FindFirstValue(ClaimTypes.Name) ?? "Клиент";
            verifiedRole = Context.User.FindFirstValue(ClaimTypes.Role) ?? VaultRoles.Member;
        }
        else
        {
            verifiedName = !string.IsNullOrWhiteSpace(senderAlias) ? senderAlias.Trim() : "Гость";
            verifiedRole = VaultRoles.Member;
        }

        var authorKey = ResolveConnectionOwnerKey() ?? Context.ConnectionId;
        var entry = supportDesk.PostMessage(authorKey, verifiedName, verifiedRole, text, orderRef, parentId);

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

        // если к сообщению привязан заказ, шлем только участникам тикета и сотрудникам, а не в общий чат
        var groups = supportDesk.ResolveTicketTargetGroups(entry);
        if (groups != null)
            await Clients.Groups(groups).SendAsync("MessagePosted", dto);
        else
            await Clients.All.SendAsync("MessagePosted", dto);
    }

    [Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
    public async Task RemoveMessage(string entryId)
    {
        if (string.IsNullOrWhiteSpace(entryId)) return;
        var existing = db.FindDialogEntry(entryId);
        if (existing == null) return;

        var groups = supportDesk.ResolveTicketTargetGroups(existing);
        if (db.RemoveDialogEntry(entryId))
        {
            if (groups != null)
                await Clients.Groups(groups).SendAsync("MessageRemoved", entryId);
            else
                await Clients.All.SendAsync("MessageRemoved", entryId);
        }
    }

    [Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
    public async Task SetTicketState(string entryId, bool isClosed)
    {
        if (string.IsNullOrWhiteSpace(entryId)) return;
        var existing = db.FindDialogEntry(entryId);
        if (existing == null) return;

        if (db.SetDialogTicketClosed(entryId, isClosed))
        {
            var groups = supportDesk.ResolveTicketTargetGroups(existing);
            if (groups != null)
                await Clients.Groups(groups).SendAsync("TicketStateChanged", new { id = entryId, isClosed });
            else
                await Clients.All.SendAsync("TicketStateChanged", new { id = entryId, isClosed });
        }
    }

    public async Task BroadcastTyping()
    {
        var name = Context.User?.Identity?.IsAuthenticated == true
            ? (Context.User.FindFirstValue(ClaimTypes.Name) ?? "Клиент")
            : "Гость";
        var role = Context.User?.FindFirstValue(ClaimTypes.Role) ?? VaultRoles.Member;

        await Clients.Others.SendAsync("PeerTyping", new { name, role });
    }
}
