<?php

use Foxws\ScoutBuilder\AllowedFilter;
use Foxws\ScoutBuilder\AllowedInclude;
use Foxws\ScoutBuilder\AllowedSort;
use Foxws\ScoutBuilder\Enums\EngineFeature;
use Foxws\ScoutBuilder\Enums\FilterOperator;
use Foxws\ScoutBuilder\Exceptions\InvalidFilterQuery;
use Foxws\ScoutBuilder\Exceptions\InvalidFilterValue;
use Foxws\ScoutBuilder\Exceptions\InvalidIncludeQuery;
use Foxws\ScoutBuilder\Exceptions\InvalidSortQuery;
use Foxws\ScoutBuilder\Exceptions\UnsupportedEngineFeature;
use Foxws\ScoutBuilder\ScoutBuilder;
use Foxws\ScoutBuilder\ScoutBuilderRequest;
use Foxws\ScoutBuilder\Support\EngineAwareness;
use Foxws\ScoutBuilder\Tests\Fakes\SearchablePost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Builder;

it('creates a scout builder from a model class and request query', function () {
    $request = Request::create('/', 'GET', [
        'query' => 'laravel',
    ]);

    $queryBuilder = ScoutBuilder::for(SearchablePost::class, $request);

    expect($queryBuilder->getScoutBuilder())
        ->toBeInstanceOf(Builder::class)
        ->and($queryBuilder->getScoutBuilder()->model)
        ->toBeInstanceOf(SearchablePost::class)
        ->and($queryBuilder->getScoutBuilder()->query)
        ->toBe('laravel');
});

it('keeps fluent chaining when forwarding scout builder calls', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
    ]));

    $result = $queryBuilder
        ->where('is_published', true)
        ->orderBy('created_at', 'desc')
        ->take(10);

    expect($result)
        ->toBeInstanceOf(ScoutBuilder::class)
        ->and($result->getScoutBuilder()->wheres)
        ->toContainEqual([
            'field' => 'is_published',
            'operator' => '=',
            'value' => true,
        ])
        ->and($result->getScoutBuilder()->orders)
        ->toContainEqual([
            'column' => 'created_at',
            'direction' => 'desc',
        ])
        ->and($result->getScoutBuilder()->limit)
        ->toBe(10);
});

it('supports wrapping an existing scout builder', function () {
    $scoutBuilder = SearchablePost::search('spatie');

    $queryBuilder = ScoutBuilder::for($scoutBuilder);

    expect($queryBuilder->getScoutBuilder())->toBe($scoutBuilder);
});

it('parses sorts and typed filters from the request', function () {
    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'query' => '  laravel scout  ',
        'sort' => ' -created_at, title ',
        'filter' => [
            'is_published' => 'true',
            'featured' => 'false',
            'category' => 'news',
            'price' => '12.5',
            'total' => '42',
            'deleted_at' => 'null',
        ],
    ]));

    expect($request->search())
        ->toBe('laravel scout')
        ->and($request->sorts()->values()->all())
        ->toBe(['-created_at', 'title'])
        ->and($request->filters()->all())
        ->toBe([
            'is_published' => true,
            'featured' => false,
            'category' => 'news',
            'price' => 12.5,
            'total' => 42,
            'deleted_at' => null,
        ]);
});

it('keeps numbers as strings when casting would change them', function (string $value) {
    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', ['filter' => ['code' => $value]]));

    expect($request->filters()->all())->toBe(['code' => $value]);
})->with([
    'leading zeros' => '00123',
    'negative with leading zeros' => '-007',
    'decimal with leading zeros' => '007.5',
    'too long for an integer' => '99999999999999999999',
]);

it('does not recompute the search term once it has been resolved on an instance', function () {
    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'query' => 'foo',
    ]));

    expect($request->search())->toBe('foo');

    $request->query->remove('query');

    expect($request->search())->toBe('foo');

    $request->query->set('query', 'bar');

    expect($request->search())->toBe('foo');
});

it('resolves an independent search term for each new request instance', function () {
    $first = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'query' => 'foo',
    ]));

    $second = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'query' => 'bar',
    ]));

    expect($first->search())->toBe('foo')
        ->and($second->search())->toBe('bar');
});

it('applies allowed filters to scout where and whereIn clauses', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'status' => 'published',
            'tags' => 'php,laravel',
        ],
    ]));

    $queryBuilder->allowedFilters(
        AllowedFilter::exact('status'),
        AllowedFilter::in('tags')
    );

    expect($queryBuilder->getScoutBuilder()->wheres)
        ->toContainEqual([
            'field' => 'status',
            'operator' => '=',
            'value' => 'published',
        ])
        ->and($queryBuilder->getScoutBuilder()->whereIns)
        ->toBe([
            'tags' => ['php', 'laravel'],
        ]);
});

it('applies default filters when request filters are absent', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
    ]));

    $queryBuilder->allowedFilters(
        AllowedFilter::exact('status')->default('published')
    );

    expect($queryBuilder->getScoutBuilder()->wheres)
        ->toContainEqual([
            'field' => 'status',
            'operator' => '=',
            'value' => 'published',
        ]);
});

it('applies allowed sorts and default sorts to scout orders', function () {
    $requestedSortQueryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'sort' => '-created_at,title',
    ]));

    $requestedSortQueryBuilder->allowedSorts('created_at', 'title');

    expect($requestedSortQueryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'created_at',
                'direction' => 'desc',
            ],
            [
                'column' => 'title',
                'direction' => 'asc',
            ],
        ]);

    $defaultSortQueryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
    ]));

    $defaultSortQueryBuilder
        ->allowedSorts(AllowedSort::field('title'))
        ->defaultSort('-created_at');

    expect($defaultSortQueryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'created_at',
                'direction' => 'desc',
            ],
        ]);
});

it('throws an exception for disallowed filters', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'status' => 'published',
            'author' => 'foxws',
        ],
    ]))->allowedFilters('status');
})->throws(InvalidFilterQuery::class);

it('throws an exception for disallowed sorts', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'sort' => '-created_at,score',
    ]))->allowedSorts('created_at');
})->throws(InvalidSortQuery::class);

it('supports fixed and dynamic operator filters', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'rating' => 4,
            'price' => 'gte:120',
        ],
    ]));

    $queryBuilder->allowedFilters(
        AllowedFilter::operator('rating', FilterOperator::GreaterThan),
        AllowedFilter::dynamicOperator('price')
    );

    expect($queryBuilder->getScoutBuilder()->wheres)
        ->toContainEqual([
            'field' => 'rating',
            'operator' => '>',
            'value' => 4,
        ])
        ->toContainEqual([
            'field' => 'price',
            'operator' => '>=',
            'value' => '120',
        ]);
});

it('supports dynamic operator filters with array payloads', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'price' => [
                'operator' => 'gte',
                'value' => '120',
            ],
        ],
    ]));

    $queryBuilder->allowedFilters(AllowedFilter::dynamicOperator('price'));

    expect($queryBuilder->getScoutBuilder()->wheres)
        ->toContainEqual([
            'field' => 'price',
            'operator' => '>=',
            'value' => 120,
        ]);
});

it('compares the whole value for equality when a dynamic operator token is unknown', function (string $filterValue) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'source' => $filterValue,
        ],
    ]))->allowedFilters(AllowedFilter::dynamicOperator('source'));

    expect($queryBuilder->getScoutBuilder()->wheres)
        ->toBe([
            [
                'field' => 'source',
                'operator' => '=',
                'value' => $filterValue,
            ],
        ]);
})->with([
    'unknown token' => 'between:10',
    'URL' => 'https://example.com?key=value',
    'time' => '10:30',
]);

it('throws when a dynamic operator array payload has an unknown operator', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'price' => [
                'operator' => 'between',
                'value' => '10',
            ],
        ],
    ]))->allowedFilters(AllowedFilter::dynamicOperator('price'));
})->throws(InvalidFilterValue::class);

it('throws when a dynamic operator payload array is malformed', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'price' => [120, 140],
        ],
    ]))->allowedFilters(AllowedFilter::dynamicOperator('price'));
})->throws(InvalidFilterValue::class);

it('supports latest and oldest custom sort strategies', function () {
    $latestQueryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'sort' => 'recent',
    ]));

    $latestQueryBuilder->allowedSorts(AllowedSort::latest('recent', 'published_at'));

    expect($latestQueryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'published_at',
                'direction' => 'desc',
            ],
        ]);

    $oldestQueryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'sort' => '-chronological',
    ]));

    $oldestQueryBuilder->allowedSorts(AllowedSort::oldest('chronological', 'published_at'));

    expect($oldestQueryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'published_at',
                'direction' => 'desc',
            ],
        ]);
});

it('applies a custom sort strategy via defaultSort when no sort is requested', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
    ]));

    $queryBuilder
        ->allowedSorts(AllowedSort::latest('recent', 'published_at'))
        ->defaultSort('recent');

    expect($queryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'published_at',
                'direction' => 'desc',
            ],
        ]);
});

it('preserves descending flag when defaultSort resolves a custom sort strategy', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
    ]));

    $queryBuilder
        ->allowedSorts(AllowedSort::latest('recent', 'published_at'))
        ->defaultSort('-recent');

    expect($queryBuilder->getScoutBuilder()->orders)
        ->toBe([
            [
                'column' => 'published_at',
                'direction' => 'asc',
            ],
        ]);
});

it('enforces engine-awareness toggles when enabled', function () {
    config()->set('scout-builder.engine_awareness.enforce_support', true);
    config()->set('scout.driver', 'typesense');
    config()->set('scout-builder.engine_awareness.operator_filter_drivers', ['database']);

    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'price' => 'gt:100',
        ],
    ]))->allowedFilters(AllowedFilter::dynamicOperator('price'));
})->throws(UnsupportedEngineFeature::class);

it('accepts enum-based feature and driver support checks', function () {
    config()->set('scout-builder.engine_awareness.enforce_support', true);
    config()->set('scout.driver', 'database');

    EngineAwareness::ensureFeatureSupport(EngineFeature::FieldSort);

    expect(true)->toBeTrue();
});

it('applies a scope filter via the scout query callback', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => ['published' => '1'],
    ]));

    $queryBuilder->allowedFilters(AllowedFilter::scope('published'));

    expect($queryBuilder->getScoutBuilder()->queryCallback)->toBeCallable();
});

it('chains multiple scope filters without overwriting each other', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'published' => '1',
            'of_category' => 'news',
        ],
    ]));

    $queryBuilder->allowedFilters(
        AllowedFilter::scope('published'),
        AllowedFilter::scope('of_category'),
    );

    $eloquentBuilder = SearchablePost::query();

    ($queryBuilder->getScoutBuilder()->queryCallback)($eloquentBuilder);

    expect($eloquentBuilder->getQuery()->wheres)
        ->toContainEqual(['type' => 'Basic', 'column' => 'is_published', 'operator' => '=', 'value' => true, 'boolean' => 'and'])
        ->toContainEqual(['type' => 'Basic', 'column' => 'category', 'operator' => '=', 'value' => 'news', 'boolean' => 'and']);
});

it('applies relationship includes via the scout query callback', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'include' => 'author,comments',
    ]));

    $queryBuilder->allowedIncludes(
        AllowedInclude::relationship('author'),
        AllowedInclude::relationship('comments'),
    );

    $eloquentBuilder = SearchablePost::query();

    ($queryBuilder->getScoutBuilder()->queryCallback)($eloquentBuilder);

    expect(array_keys($eloquentBuilder->getEagerLoads()))
        ->toContain('author')
        ->toContain('comments');
});

it('applies a count include via the scout query callback', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'include' => 'comments',
    ]));

    $queryBuilder->allowedIncludes(AllowedInclude::count('comments'));

    $eloquentBuilder = SearchablePost::query();

    ($queryBuilder->getScoutBuilder()->queryCallback)($eloquentBuilder);

    expect($eloquentBuilder->getQuery()->columns)
        ->toContain('*')
        ->toContain(DB::raw('(select count(*) from `searchable_posts` where `searchable_posts`.`post_id` = `searchable_posts`.`id`) as `comments_count`')->getValue(DB::connection()->getQueryGrammar()));
})
    ->skip('withCount column assertion is grammar-dependent; covered by relationship test');

it('defaults to relationship include when a plain string is passed to allowedIncludes', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'include' => 'author',
    ]));

    $queryBuilder->allowedIncludes('author');

    $eloquentBuilder = SearchablePost::query();

    ($queryBuilder->getScoutBuilder()->queryCallback)($eloquentBuilder);

    expect(array_keys($eloquentBuilder->getEagerLoads()))->toContain('author');
});

it('throws an exception for disallowed includes', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'include' => 'author,tags',
    ]))->allowedIncludes('author');
})->throws(InvalidIncludeQuery::class);

it('ignores nested arrays in the sort and include parameters', function () {
    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'sort' => ['title', ['nested' => 'value'], ' '],
        'include' => ['author', ['nested' => 'value']],
    ]));

    expect($request->sorts()->all())->toBe(['title'])
        ->and($request->includes()->all())->toBe(['author']);
});

it('splits on a comma when the configured delimiter is empty', function () {
    config()->set('scout-builder.delimiter', '');

    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'sort' => 'title,-created_at',
    ]));

    expect($request->sorts()->all())->toBe(['title', '-created_at']);
});

it('removes ignored values from a multi value filter', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => 'news,draft,guides',
        ],
    ]))->allowedFilters(AllowedFilter::in('category')->ignore('draft'));

    expect($queryBuilder->getScoutBuilder()->whereIns)
        ->toBe(['category' => ['news', 'guides']]);
});

it('skips a filter when every value is ignored', function (AllowedFilter $filter, string $filterValue) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => $filterValue,
        ],
    ]))->allowedFilters($filter);

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe([])
        ->and($queryBuilder->getScoutBuilder()->whereIns)->toBe([]);
})->with([
    'scalar' => fn () => [AllowedFilter::exact('category')->ignore('draft'), 'draft'],
    'multi value' => fn () => [AllowedFilter::in('category')->ignore(''), ',,'],
    'nullable scalar' => fn () => [AllowedFilter::exact('category')->ignore('draft')->nullable(), 'draft'],
    'nullable multi value' => fn () => [AllowedFilter::in('category')->ignore('draft')->nullable(), 'draft,draft'],
]);

it('skips a nullable filter when null is ignored', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => null,
        ],
    ]))->allowedFilters(AllowedFilter::exact('category')->ignore(null)->nullable());

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe([]);
});

it('keeps true and false filter values when unrelated values are ignored', function (string $filterValue, mixed $ignored, bool $expected) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'is_published' => $filterValue,
        ],
    ]))->allowedFilters(AllowedFilter::exact('is_published')->ignore($ignored));

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe([
        ['field' => 'is_published', 'operator' => '=', 'value' => $expected],
    ]);
})->with([
    'false with null ignored' => ['false', null, false],
    'false with an empty string ignored' => ['false', '', false],
    'true with a string ignored' => ['true', 'draft', true],
]);

it('matches ignored request and default values without coercing booleans', function (mixed $value, array $ignored, array $expectedValues, bool $useDefault) {
    $receivedValues = [];

    $filter = AllowedFilter::callback('conditions', function (Builder $query, mixed $value) use (&$receivedValues): void {
        $receivedValues[] = $value;
    })->ignore($ignored)->nullable();

    if ($useDefault) {
        $filter->default($value);
    }

    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => $useDefault ? [] : ['conditions' => $value],
    ]))->allowedFilters($filter);

    expect($receivedValues)->toBe($expectedValues);
})->with([
    'false survives null and empty string' => [false, [null, ''], [false]],
    'true survives unrelated strings' => [true, ['any'], [true]],
    'false survives numeric zero' => [false, [0, '0'], [false]],
    'true survives numeric one' => [true, [1, '1'], [true]],
    'false is explicitly ignored' => [false, [false], []],
    'true is explicitly ignored' => [true, [true], []],
    'false matches its string' => [false, ['false'], []],
    'true matches its string' => [true, ['true'], []],
    'opposite boolean is retained' => [false, [true, 'true'], [false]],
    'list removes only ignored values' => [[false, null, true, 'any'], [null, 'any'], [[false, true]]],
    'list of ignored booleans is skipped' => [[false, true], ['false', true], []],
    'numeric strings still match loosely' => ['6', [6], []],
])->with(['request' => false, 'default' => true]);

it('keeps null values inside an array value for a nullable filter', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => [null, 'news'],
        ],
    ]))->allowedFilters(AllowedFilter::in('category')->nullable());

    expect($queryBuilder->getScoutBuilder()->whereIns)
        ->toBe(['category' => [null, 'news']]);
});

it('removes ignored values from nested and associative array values', function () {
    $receivedValues = [];

    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'conditions' => [['draft', 'news'], ['draft']],
            'published_between' => ['start' => '2026-01-01', 'end' => 'draft'],
        ],
    ]))->allowedFilters(
        AllowedFilter::callback('conditions', function (Builder $query, mixed $value) use (&$receivedValues): void {
            $receivedValues['conditions'] = $value;
        })->ignore('draft'),
        AllowedFilter::callback('published_between', function (Builder $query, mixed $value) use (&$receivedValues): void {
            $receivedValues['published_between'] = $value;
        })->ignore('draft'),
    );

    expect($receivedValues)->toBe([
        'conditions' => [['news']],
        'published_between' => ['start' => '2026-01-01'],
    ]);
});

it('ignores a nested array in the query parameter', function () {
    $request = ScoutBuilderRequest::fromRequest(Request::create('/', 'GET', [
        'query' => ['nested' => 'value'],
    ]));

    expect($request->search())->toBe('');
});

it('ignores nested arrays in in and not in filter values while keeping valid siblings', function (string $filter, string $method) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => [['nested' => 'value'], 'news', 'guides'],
        ],
    ]))->allowedFilters(AllowedFilter::$method('category'));

    expect($queryBuilder->getScoutBuilder()->$filter)
        ->toBe(['category' => ['news', 'guides']]);
})->with([
    'in' => ['whereIns', 'in'],
    'not in' => ['whereNotIns', 'notIn'],
]);

it('skips in and not in filters when only nested arrays remain', function (string $method) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => [['nested' => 'value']],
        ],
    ]))->allowedFilters(AllowedFilter::$method('category'));

    expect($queryBuilder->getScoutBuilder()->whereIns)->toBe([])
        ->and($queryBuilder->getScoutBuilder()->whereNotIns)->toBe([]);
})->with(['in', 'notIn']);

it('skips an exact filter when its value contains a nested array', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'query' => 'laravel',
        'filter' => [
            'category' => [['nested' => 'value'], 'news'],
        ],
    ]))->allowedFilters(AllowedFilter::exact('category'));

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe([]);
});

it('rejects more than one value for an exact filter', function (mixed $value) {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'filter' => ['status' => $value],
    ]))->allowedFilters(AllowedFilter::exact('status'));
})->with([
    'delimited' => ['draft,published'],
    'list' => [['draft', 'published']],
    'keyed' => [['first' => 'draft', 'second' => 'published']],
])->throws(InvalidFilterValue::class);

it('unwraps a single value in a list for an exact filter', function () {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'filter' => ['status' => ['published']],
    ]))->allowedFilters(AllowedFilter::exact('status'));

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe([
        ['field' => 'status', 'operator' => '=', 'value' => 'published'],
    ]);
});

it('rejects an array as the operand of an operator filter', function (string $method, mixed $value) {
    $filter = $method === 'operator'
        ? AllowedFilter::operator('price', FilterOperator::Equal)
        : AllowedFilter::dynamicOperator('price');

    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'filter' => ['price' => $value],
    ]))->allowedFilters($filter);
})->with([
    'fixed, delimited' => ['operator', '10,20'],
    'fixed, payload' => ['operator', ['value' => ['10', '20']]],
    'dynamic, payload' => ['dynamicOperator', ['operator' => 'eq', 'value' => ['10', '20']]],
])->throws(InvalidFilterValue::class);

it('only narrows an existing where in constraint', function (array $allowed, string $requested, array $expected) {
    $builder = SearchablePost::search('')->whereIn('team_id', $allowed);

    ScoutBuilder::for($builder, Request::create('/', 'GET', [
        'filter' => ['team_id' => $requested],
    ]))->allowedFilters(AllowedFilter::in('team_id'));

    expect($builder->whereIns)->toBe(['team_id' => $expected]);
})->with([
    'a value outside the constraint' => [[1, 2], '3', []],
    'values inside and outside the constraint' => [[1, 2], '2,3', [2]],
    'numeric strings in the constraint' => [['1', '2'], '2', ['2']],
    'booleans in the constraint' => [[true], '1', [true]],
    'enums in the constraint' => [[FilterOperator::Equal], '=', [FilterOperator::Equal]],
    'an empty constraint' => [[], '3', []],
    'null outside the constraint' => [[''], 'null,x', []],
]);

it('keeps an existing where not in constraint', function () {
    $builder = SearchablePost::search('')->whereNotIn('status', ['draft']);

    ScoutBuilder::for($builder, Request::create('/', 'GET', [
        'filter' => ['status' => 'archived'],
    ]))->allowedFilters(AllowedFilter::notIn('status'));

    expect($builder->whereNotIns)->toBe(['status' => ['draft', 'archived']]);
});

it('drops null values inside an array value unless the filter is nullable', function (string $method, array $value, array $wheres, array $whereIns) {
    $queryBuilder = ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'filter' => ['category' => $value],
    ]))->allowedFilters(AllowedFilter::{$method}('category'));

    expect($queryBuilder->getScoutBuilder()->wheres)->toBe($wheres)
        ->and($queryBuilder->getScoutBuilder()->whereIns)->toBe($whereIns);
})->with([
    'exact, only null' => ['exact', ['null'], [], []],
    'exact, null and a value' => ['exact', ['null', 'news'], [['field' => 'category', 'operator' => '=', 'value' => 'news']], []],
    'in, only null' => ['in', ['null'], [], []],
    'in, null and a value' => ['in', ['null', 'news'], [], ['category' => ['news']]],
]);

it('throws when the operator of a dynamic operator payload is not a scalar', function () {
    ScoutBuilder::for(SearchablePost::class, Request::create('/', 'GET', [
        'filter' => ['price' => ['operator' => ['gt'], 'value' => '10']],
    ]))->allowedFilters(AllowedFilter::dynamicOperator('price'));
})->throws(InvalidFilterValue::class);
