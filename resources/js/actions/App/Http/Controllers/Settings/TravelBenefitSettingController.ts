import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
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
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rate
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
export const rate = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rate.url(options),
    method: 'post',
})

rate.definition = {
    methods: ["post"],
    url: '/settings/travel-benefits/rates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rate
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
rate.url = (options?: RouteQueryOptions) => {
    return rate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rate
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
rate.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rate
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
const rateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::rate
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:36
* @route '/settings/travel-benefits/rates'
*/
rateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rate.url(options),
    method: 'post',
})

rate.form = rateForm

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policy
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
export const policy = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: policy.url(options),
    method: 'post',
})

policy.definition = {
    methods: ["post"],
    url: '/settings/travel-benefits/policies',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policy
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policy.url = (options?: RouteQueryOptions) => {
    return policy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policy
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policy.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: policy.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policy
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
const policyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policy.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\TravelBenefitSettingController::policy
* @see app/Http/Controllers/Settings/TravelBenefitSettingController.php:49
* @route '/settings/travel-benefits/policies'
*/
policyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policy.url(options),
    method: 'post',
})

policy.form = policyForm

const TravelBenefitSettingController = { edit, update, rate, policy }

export default TravelBenefitSettingController