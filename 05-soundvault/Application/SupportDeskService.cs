using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application;

public class SupportDeskService(IVaultDatabase db)
{
    public SupportDialogEntry PostMessage(
        string authorKey,
        string authorName,
        string authorRole,
        string text,
        string? orderReference,
        string? parentEntryId)
    {
        string? parentAuthor = null;
        string? parentSnippet = null;
        if (!string.IsNullOrWhiteSpace(parentEntryId))
        {
            var parent = db.FindDialogEntry(parentEntryId);
            if (parent != null)
            {
                parentAuthor = parent.AuthorName;
                parentSnippet = parent.Text.Length > 75 ? parent.Text[..75] + "…" : parent.Text;
            }
        }

        var entry = new SupportDialogEntry
        {
            AuthorKey = authorKey,
            AuthorName = authorName,
            AuthorRole = authorRole,
            Text = text.Trim(),
            OrderReference = string.IsNullOrWhiteSpace(orderReference) ? null : orderReference.Trim(),
            ParentEntryId = string.IsNullOrWhiteSpace(parentEntryId) ? null : parentEntryId,
            ParentAuthor = parentAuthor,
            ParentSnippet = parentSnippet,
            SentAt = DateTime.UtcNow
        };

        db.AppendDialogEntry(entry);
        return entry;
    }

    public List<string>? ResolveTicketTargetGroups(SupportDialogEntry entry)
    {
        if (!entry.IsOrderTicket || string.IsNullOrEmpty(entry.OrderReference))
        {
            return null;
        }

        var groups = new HashSet<string> { "SoundVaultStaff" };
        if (!string.IsNullOrEmpty(entry.AuthorKey))
        {
            groups.Add($"owner_{entry.AuthorKey}");
        }
        var order = db.FindOrderByCode(entry.OrderReference);
        if (order != null && !string.IsNullOrEmpty(order.OwnerKey))
        {
            groups.Add($"owner_{order.OwnerKey}");
        }
        return groups.ToList();
    }
}
