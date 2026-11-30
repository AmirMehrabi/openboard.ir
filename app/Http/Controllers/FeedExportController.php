<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use XMLWriter;

class FeedExportController extends Controller
{
    public function __invoke(string $feed = 'new'): Response
    {
        abort_if($feed === 'top' && ! config('board.ranked'), 404);

        $base = rtrim(config('app.url'), '/');
        $body = Cache::remember('board:rss:'.hash('sha256', $base).':'.$feed, now()->addMinutes(5), function () use ($feed, $base): string {
            $query = DB::table('submissions')->whereNull('hidden_at');
            if (in_array($feed, ['ask', 'show'], true)) {
                $query->where('type', $feed);
            }
            $items = $query->orderByDesc($feed === 'top' ? 'ranking_score' : 'created_at')
                ->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();

            $xml = new XMLWriter;
            $xml->openMemory();
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('rss');
            $xml->writeAttribute('version', '2.0');
            $xml->startElement('channel');
            $xml->writeElement('title', 'OpenBoard');
            $xml->writeElement('link', $base.'/?feed='.$feed);
            $xml->writeElement('description', 'OpenBoard community discussion');
            foreach ($items as $item) {
                $url = $base.'/item/'.$item->id;
                $xml->startElement('item');
                $xml->writeElement('title', preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $item->title));
                $xml->writeElement('link', $url);
                $xml->writeElement('guid', $url);
                $xml->writeElement('pubDate', Carbon::parse($item->created_at, 'UTC')->toRfc2822String());
                $xml->endElement();
            }
            $xml->endDocument();

            return $xml->outputMemory();
        });

        return response($body, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
