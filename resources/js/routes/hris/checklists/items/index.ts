import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignment
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
export const assignment = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignment.url(args, options),
    method: 'patch',
})

assignment.definition = {
    methods: ["patch"],
    url: '/hris/checklists/items/{item}/assignment',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignment
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignment.url = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { item: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { item: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            item: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return assignment.definition.url
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignment
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignment.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignment.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignment
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
const assignmentForm = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignment.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignment
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignmentForm.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignment.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

assignment.form = assignmentForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggle
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
export const toggle = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggle.url(args, options),
    method: 'patch',
})

toggle.definition = {
    methods: ["patch"],
    url: '/hris/checklists/items/{item}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggle
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggle.url = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { item: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { item: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            item: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return toggle.definition.url
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggle
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggle.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggle.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggle
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
const toggleForm = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggle.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggle
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggleForm.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggle.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

toggle.form = toggleForm

const items = {
    assignment: Object.assign(assignment, assignment),
    toggle: Object.assign(toggle, toggle),
}

export default items