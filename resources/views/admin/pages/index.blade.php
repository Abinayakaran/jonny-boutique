<x-layouts.admin title="Pages" heading="Pages" subheading="About, size guide, policies and other information pages.">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add page</a></x-slot:actions>
    <div class="admin-card overflow-x-auto">
        @if ($pages->isEmpty())
            <x-admin.empty icon="file" title="No pages yet" />
        @else
            <table class="admin-table">
                <thead><tr><th>Title</th><th>URL</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($pages as $p)
                        <tr>
                            <td class="font-semibold"><a href="{{ route('admin.pages.edit', $p) }}" class="hover:text-brand-700">{{ $p->title }}</a></td>
                            <td class="text-xs text-muted">/page/{{ $p->slug }}</td>
                            <td class="space-x-1"><span @class(['badge-green' => $p->is_published, 'badge-grey' => ! $p->is_published])>{{ $p->is_published ? 'Published' : 'Draft' }}</span>@if ($p->show_in_footer)<span class="badge-grey">Footer</span>@endif</td>
                            <td class="text-muted">{{ $p->updated_at->diffForHumans() }}</td>
                            <td class="text-right whitespace-nowrap">
                                @if ($p->is_published)<a href="{{ $p->url() }}" target="_blank" rel="noopener" class="rounded-md p-1.5 text-muted hover:bg-sand" aria-label="View {{ $p->title }}"><x-icon name="external" class="inline size-4" /></a>@endif
                                <a href="{{ route('admin.pages.edit', $p) }}" class="rounded-md p-1.5 text-muted hover:bg-sand" aria-label="Edit {{ $p->title }}"><x-icon name="edit" class="inline size-4" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-layouts.admin>
