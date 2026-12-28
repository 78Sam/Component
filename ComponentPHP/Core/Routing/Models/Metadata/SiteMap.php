<?php

declare(strict_types=1);

namespace Core\Routing\Models\Metadata;

final class SiteMap
{
    /** @var array<string, list<SiteMapEntry>> */
    private array $siteMapEntriesByName = [];

    /** @var array<string, SiteMapEntry> */
    private array $siteMapEntriesByRoute = [];

    // @mago-expect lint:halstead
    public function add(SiteMapEntry $siteMapEntry): self
    {
        // Only one entry per route is allowed. e.g. '/home'

        if (array_key_exists($siteMapEntry->route, $this->siteMapEntriesByRoute)) {
            throw new \LogicException("Site map entry already exists for route: '{$siteMapEntry->route}'");
        }
        $this->siteMapEntriesByRoute[$siteMapEntry->route] = $siteMapEntry;

        // We allow multiple names per route as a route attribute can define multiple routes
        // e.g. #[Route(['/', '/home'], name: 'app_home')]
        //      #[Route(['/landing-page'], name: 'app_home')]

        if (!array_key_exists($siteMapEntry->name, $this->siteMapEntriesByName)) {
            $this->siteMapEntriesByName[$siteMapEntry->name] = [];
        }

        // But we don't allow a name to be associated to different HTTP Verbs
        // e.g. #[Route(['/delete'], name: 'app_delete', HTTPVerbs: ['DELETE'])]
        //      #[Route(['/edit'], name: 'app_delete', HTTPVerbs: ['PATCH'])]

        foreach ($this->siteMapEntriesByName[$siteMapEntry->name] as $existingEntry) {
            if ($siteMapEntry->method !== $existingEntry->method) {
                throw new \LogicException(
                    "Site map entry already with a different method exists for name: '{$siteMapEntry->name}'",
                );
            }
        }
        $this->siteMapEntriesByName[$siteMapEntry->name][] = $siteMapEntry;

        return $this;
    }

    /**
     * @return null|list<SiteMapEntry>
     */
    public function getSiteMapEntryByName(string $name): ?array
    {
        return $this->siteMapEntriesByName[$name] ?? null;
    }

    public function getSiteMapEntryByRoute(string $route): ?SiteMapEntry
    {
        return $this->siteMapEntriesByRoute[$route] ?? null;
    }

    /**
     * @return list<SiteMapEntry>
     */
    public function getDynamicSiteMapEntries(): array
    {
        return array_values(array_filter(
            $this->siteMapEntriesByRoute,
            static fn(SiteMapEntry $siteMapEntry): bool => $siteMapEntry->isDynamic(),
        ));
    }
}
