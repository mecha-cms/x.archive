<?php

namespace {
    // Disable this extension if `page` extension is disabled or removed ;)
    if (!isset($state->x->page)) {
        return;
    }
    // Initialize layout variable(s)
    \lot('archive', new \Time);
}

namespace x\archive {
    function route__archive($content, $path, $query, $hash) {
        if (null !== $content) {
            return $content;
        }
        \extract(\lot(), \EXTR_SKIP);
        if ($part = \x\page\part($path = \trim($path ?? "", '/'))) {
            $path = \substr($path, 0, -\strlen('/' . $part));
        }
        $at = ($part ?? 0) - 1;
        if ($at < 0 || !$path) {
            return $content;
        }
        if (!$file = \exist(\LOT . \D . 'page' . \D . \rawurldecode($path) . '.{' . ($x = \x\page\x()) . '}', 1)) {
            return $content;
        }
        if (!$name = $state->q('archive.name')) {
            return $content;
        }
        // For `/…/archive/:name/:part`
        \lot('page', $page = new \Page($file));
        $chunk = $state->x->archive->lot->chunk ?? $page->chunk ?? 5;
        $sort = \patch([-1, 'time'], (array) ($page->sort ?? []), (array) ($state->x->archive->lot->sort ?? []));
        $sub = \trim($state->x->archive->sub ?? 'archive', '/');
        if ($pages = $page->children($x, 0)) {
            $pages = $pages->is(function ($v) use ($name) {
                return 0 === \strpos(\strtr($v->time . '-', [
                    ' ' => '-',
                    ':' => '-'
                ]), $name . '-');
            })->sort($sort);
        } else {
            $pages = new \Pages;
        }
        \lot('t')[] = $page->title;
        \lot('t')[] = \i('Archive');
        $a = \explode('-', $name);
        if (isset($a[1])) {
            \lot('t')[] = (new \Time($a[0] . '-' . $a[1] . '-01 00:00:00'))('%B %Y');
        } else {
            \lot('t')[] = $a[0];
        }
        if ($at > 0) {
            \lot('t')[] = \i('Page %d', [$part]);
        }
        $pager = \Pager::from($pages);
        $pager->path = $path . '/' . $sub . '/' . $name;
        \lot('pager', $pager = $pager->chunk($chunk, $at));
        \lot('pages', $pages = $pages->chunk($chunk, $at));
        if (0 === ($count = \q($pages))) {
            \lot('t')[] = \i('Error');
        }
        \State::set([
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
        // No part of the path can start with a `#` or `~`
        $p = '/' . \rawurldecode($path);
        if (false !== \strpos($p, '/#') || false !== \strpos($p, '/~')) {
            return 404;
        }
        \extract(\lot(), \EXTR_SKIP);
        $sub = \trim($state->x->archive->sub ?? 'archive', '/');
        if (!$part = \x\page\part($path = \trim($path ?? "", '/'))) {
            return $content;
        }
        $path = \substr($path, 0, -\strlen('/' . $part));
        $path = \dirname($path); // Remove the name (time) part
        if ($sub !== \basename($path)) {
            return $content;
        }
        return \Hook::hit('route.archive', [$content, \dirname($path) . '/' . $part, $query, $hash]);
    }
    if ($part = \x\page\part($path = \trim($link->path ?? "", '/'))) {
        $path = \substr($path, 0, -\strlen('/' . $part));
    }
    $at = ($part ?? 0) - 1;
    $sub = \trim($state->x->archive->sub ?? 'archive', '/');
    // For `/…/archive/:name/:part`
    if ($at >= 0 && $sub === \basename(\dirname($path = \rawurldecode($path))) && !\exist(\LOT . \D . 'page' . \D . $path . '.{' . \x\page\x() . '}', 1)) {
        $t = \implode('-', \explode('-', $name = \basename($path)) + ['1970', '01', '01', '00', '00', '00']);
        $time = \DateTime::createFromFormat('Y-m-d-H-i-s', $t, new \DateTimeZone($state->zone));
        if ($time && $t === $time->format('Y-m-d-H-i-s')) {
            \Hook::set('route.archive', __NAMESPACE__ . "\\route__archive", 100);
            \Hook::set('route.page', __NAMESPACE__ . "\\route__page", 90);
            \lot('archive', new \Time($t));
            \State::set([
                'is' => ['archives' => true],
                'q' => [
                    'archive' => [
                        'name' => $name,
                        'part' => $part
                    ]
                ]
            ]);
        }
    }
}