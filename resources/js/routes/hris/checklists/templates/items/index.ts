import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::store
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
export const store = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/checklists/templates/{template}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::store
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
store.url = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { template: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: typeof args.template === 'object'
        ? args.template.id
        : args.template,
    }

    return store.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::store
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
store.post = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::store
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
const storeForm = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::store
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
storeForm.post = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroy
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
export const destroy = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/hris/checklists/templates/{template}/items/{item}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroy
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroy.url = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            template: args[0],
            item: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: typeof args.template === 'object'
        ? args.template.id
        : args.template,
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return destroy.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroy
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroy.delete = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroy
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
const destroyForm = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroy
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroyForm.delete = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const items = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default items