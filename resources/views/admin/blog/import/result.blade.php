@extends('admin.layouts.app')

@section('title', 'WordPress import result')

@section('content')
@php
    $badge = ['imported' => 'success', 'updated' => 'info', 'skipped' => 'secondary', 'failed' => 'danger'];
@endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h4 class="mb-0">Import finished</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.blog.import.create', ['country_id' => $country->id ?? null]) }}" class="btn btn-outline-secondary">Import another file</a>
            <a href="{{ route('admin.blog.posts.index', ['country_id' => $country->id ?? null]) }}" class="btn btn-primary">View posts</a>
        </div>
    </div>

    <div class="alert alert-{{ $report['failed'] ? 'warning' : 'success' }}">
        <strong>{{ $report['imported'] }}</strong> imported,
        <strong>{{ $report['updated'] }}</strong> updated,
        <strong>{{ $report['skipped'] }}</strong> skipped@if($report['failed']), <strong>{{ $report['failed'] }}</strong> failed@endif.
        {{ $report['comments'] }} {{ \Illuminate\Support\Str::plural('comment', $report['comments']) }} and {{ $report['images'] }} {{ \Illuminate\Support\Str::plural('image', $report['images']) }} added.
        Open each post to check it before publishing; imported drafts and scheduled posts are not public yet.
    </div>

    @if($report['failed_images'])
        <div class="alert alert-warning">
            <strong>{{ count($report['failed_images']) }} {{ \Illuminate\Support\Str::plural('image', count($report['failed_images'])) }} could not be copied</strong> and still point at the old site:
            <ul class="mb-0 mt-2 small">
                @foreach($report['failed_images'] as $url => $why)
                    <li><span class="text-break">{{ $url }}</span> ({{ $why }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead class="table-light"><tr><th>Post</th><th>Result</th><th>Details</th></tr></thead>
                <tbody>
                    @foreach($report['posts'] as $row)
                        <tr>
                            <td style="white-space: normal;">
                                @if($row['post'])
                                    <a href="{{ route('admin.blog.posts.edit', $row['post']) }}">{{ $row['title'] }}</a>
                                @else
                                    {{ $row['title'] }}
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $badge[$row['action']] }}">{{ ucfirst($row['action']) }}</span></td>
                            <td class="text-muted small" style="white-space: normal;">{{ $row['note'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
