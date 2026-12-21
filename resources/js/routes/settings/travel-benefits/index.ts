import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/travel-benefits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::edit
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:15
* @route '/settings/travel-benefits'
*/
editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::update
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:28
* @route '/settings/travel-benefits'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/travel-benefits',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::update
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:28
* @route '/settings/travel-benefits'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::update
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:28
* @route '/settings/travel-benefits'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::update
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:28
* @route '/settings/travel-benefits'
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
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::update
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:28
* @route '/settings/travel-benefits'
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

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rates
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
export const rates = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rates.url(options),
    method: 'post',
})

rates.definition = {
    methods: ["post"],
    url: '/settings/travel-benefits/rates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rates
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
rates.url = (options?: RouteQueryOptions) => {
    return rates.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rates
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
rates.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rates.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rates
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
const ratesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rates.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rates
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
ratesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rates.url(options),
    method: 'post',
})

rates.form = ratesForm

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policies
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
export const policies = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: policies.url(options),
    method: 'post',
})

policies.definition = {
    methods: ["post"],
    url: '/settings/travel-benefits/policies',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policies
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policies.url = (options?: RouteQueryOptions) => {
    return policies.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policies
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policies.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: policies.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policies
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
const policiesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policies.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policies
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policiesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policies.url(options),
    method: 'post',
})

policies.form = policiesForm

const travelBenefits = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
    rates: Object.assign(rates, rates),
    policies: Object.assign(policies, policies),
}

export default travelBenefits