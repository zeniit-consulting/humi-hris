import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:197
* @route '/hris/kasbons/settings'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/hris/kasbons/settings',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:197
* @route '/hris/kasbons/settings'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:197
* @route '/hris/kasbons/settings'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:197
* @route '/hris/kasbons/settings'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:197
* @route '/hris/kasbons/settings'
*/
updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const settings = {
    update: Object.assign(update, update),
}

export default settings