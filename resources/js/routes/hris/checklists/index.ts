import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import employees from './employees'
import items from './items'
import templates from './templates'
/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/checklists',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
export const sync = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/hris/checklists/{checklist}/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
sync.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { checklist: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { checklist: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            checklist: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        checklist: typeof args.checklist === 'object'
        ? args.checklist.id
        : args.checklist,
    }

    return sync.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
sync.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
const syncForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
syncForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

sync.form = syncForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::review
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
export const review = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: review.url(args, options),
    method: 'post',
})

review.definition = {
    methods: ["post"],
    url: '/hris/checklists/{checklist}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::review
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
review.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { checklist: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { checklist: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            checklist: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        checklist: typeof args.checklist === 'object'
        ? args.checklist.id
        : args.checklist,
    }

    return review.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::review
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
review.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: review.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::review
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
const reviewForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: review.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::review
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
reviewForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: review.url(args, options),
    method: 'post',
})

review.form = reviewForm

const checklists = {
    index: Object.assign(index, index),
    employees: Object.assign(employees, employees),
    sync: Object.assign(sync, sync),
    review: Object.assign(review, review),
    items: Object.assign(items, items),
    templates: Object.assign(templates, templates),
}

export default checklists