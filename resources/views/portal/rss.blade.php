{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0">
<channel>
    <title>{{ $project->name }} Changelog</title>
    <link>{{ route('portal.changelog', $project) }}</link>
    <description>{{ $project->description }}</description>
    <language>{{ $project->locale }}</language>
    @foreach($entries as $entry)
    <item>
        <title>{{ $entry->title }}</title>
        <link>{{ route('portal.changelog.show', [$project, $entry->id]) }}</link>
        <guid>{{ route('portal.changelog.show', [$project, $entry->id]) }}</guid>
        <pubDate>{{ $entry->published_at->toRssString() }}</pubDate>
        <description>{{ (string) \App\Support\Markdown::render($entry->body) }}</description>
    </item>
    @endforeach
</channel>
</rss>
