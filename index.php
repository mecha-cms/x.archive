<?php

namespace {
    // Disable this extension if `page` extension is disabled or removed ;)
    if (!isset($state->x->page)) {
        return;
    }
    // Initialize layout variable(s)
    _top('archive', new Time);
}

namespace x\archive {
    use DateTime, DateTimeZone;
    use Hook, Page, Pager, Pages, State, Time;
    use const D, LOT;
    use const EXTR_SKIP;
    use function _exist, _lot, i, q, x\page\part, x\page\x;
    use function array_replace, basename, dirname, explode, extract, implode, rawurldecode, strlen, strpos, strtr, substr, trim;
    function route__archive($content, $path, $query, $hash) {
        if (null !== $content) {
            return $content;
        }
        extract(_top(), EXTR_SKIP);
        if ($part = part($path = trim($path ?? "", '/'))) {
            $path = substr($path, 0, -strlen('/' . $part));
        }
        $at = ($part ?? 0) - 1;
        if ($at < 0 || !$path) {
            return $content;
        }
        if (!$file = _exist(LOT . D . 'page' . D . rawurldecode($path) . '.{' . ($x = x()) . '}', 1)) {
            return $content;
        }
        if (!$name = $state->q('archive.name')) {
            return $content;
        }
        // For `/…/archive/:name/:part`
        _top('page', $page = new Page($file));
        $chunk = $state->x->archive->lot->chunk ?? $page->chunk ?? 5;
        $sort = array_replace([-1, 'time'], (array) ($page->sort ?? []), (array) ($state->x->archive->lot->sort ?? []));
        $sub = trim($state->x->archive->sub ?? 'archive', '/');
        if ($pages = $page->children($x, 0)) {
            $pages = $pages->is(function ($v) use ($name) {
                return 0 === strpos(strtr($v->time . '-', [
                    ' ' => '-',
                    ':' => '-'
                ]), $name . '-');
            })->sort($sort);
        } else {
            $pages = new Pages;
        }
        _top('t')[] = $page->title;
        _top('t')[] = i('Archive');
        $a = explode('-', $name);
        if (isset($a[1])) {
            _top('t')[] = (new Time($a[0] . '-' . $a[1] . '-01 00:00:00'))('%B %Y');
        } else {
            _top('t')[] = $a[0];
        }
        if ($at > 0) {
            _top('t')[] = i('Page %d', [$part]);
        }
        $pager = Pager::from($pages);
        $pager->path = $path . '/' . $sub . '/' . $name;
        _top('pager', $pager = $pager->chunk($chunk, $at));
        _top('pages', $pages = $pages->chunk($chunk, $at));
        if (0 === ($count = q($pages))) {
            _top('t')[] = i('Error');
        }
        State::set([
            'has' => [
                'next' => !!$pager->next,
                'parent' => !!$page->parent,
                'prev' => !!$pager->prev
            ],
            'is' => ['error' => 0 === $count ? 404 : false],
            'with' => ['pages' => $count > 0]
        ]);
        return 0 === $count ? 404 : 200;
    }
    function route__page($content, $path, $query, $hash) {
        if (null !== $content) {
            return $content;
        }
        extract(_top(), EXTR_SKIP);
        $sub = trim($state->x->archive->sub ?? 'archive', '/');
        if (!$part = part($path = trim($path ?? "", '/'))) {
            return $content;
        }
        $path = substr($path, 0, -strlen('/' . $part));
        $path = dirname($path); // Remove the name (time) part
        if ($sub !== basename($path)) {
            return $content;
        }
        return Hook::hit('route.archive', [$content, dirname($path) . '/' . $part, $query, $hash]);
    }
    if ($part = part($path = trim($link->path ?? "", '/'))) {
        $path = substr($path, 0, -strlen('/' . $part));
    }
    $at = ($part ?? 0) - 1;
    $sub = trim($state->x->archive->sub ?? 'archive', '/');
    // For `/…/archive/:name/:part`
    if ($at >= 0 && $sub === basename(dirname($path = rawurldecode($path))) && !_exist(LOT . D . 'page' . D . $path . '.{' . x() . '}', 1)) {
        $t = implode('-', explode('-', $name = basename($path)) + ['1970', '01', '01', '00', '00', '00']);
        $time = DateTime::createFromFormat('Y-m-d-H-i-s', $t, new DateTimeZone($state->zone));
        if ($time && $t === $time->format('Y-m-d-H-i-s')) {
            Hook::set('route.archive', route__archive(...), 100);
            Hook::set('route.page', route__page(...), 90);
            State::set([
                'is' => ['archives' => true],
                'q' => [
                    'archive' => [
                        'name' => $name,
                        'part' => $part
                    ]
                ]
            ]);
            _top('archive', new Time($t));
        }
    }
}