import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/api/mobile/v1/portal/quota-early-leave'
*/
const storec14634ca5f6fc10185d9374ec24130af = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storec14634ca5f6fc10185d9374ec24130af.url(options),
    method: 'post',
})

storec14634ca5f6fc10185d9374ec24130af.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/quota-early-leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/api/mobile/v1/portal/quota-early-leave'
*/
storec14634ca5f6fc10185d9374ec24130af.url = (options?: RouteQueryOptions) => {
    return storec14634ca5f6fc10185d9374ec24130af.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/api/mobile/v1/portal/quota-early-leave'
*/
storec14634ca5f6fc10185d9374ec24130af.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storec14634ca5f6fc10185d9374ec24130af.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/api/mobile/v1/portal/quota-early-leave'
*/
const storec14634ca5f6fc10185d9374ec24130afForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storec14634ca5f6fc10185d9374ec24130af.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/api/mobile/v1/portal/quota-early-leave'
*/
storec14634ca5f6fc10185d9374ec24130afForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storec14634ca5f6fc10185d9374ec24130af.url(options),
    method: 'post',
})

storec14634ca5f6fc10185d9374ec24130af.form = storec14634ca5f6fc10185d9374ec24130afForm
/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/portal/api/quota-early-leave'
*/
const storeb7cc9fb23a4e987eaf19331eebe60908 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb7cc9fb23a4e987eaf19331eebe60908.url(options),
    method: 'post',
})

storeb7cc9fb23a4e987eaf19331eebe60908.definition = {
    methods: ["post"],
    url: '/portal/api/quota-early-leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/portal/api/quota-early-leave'
*/
storeb7cc9fb23a4e987eaf19331eebe60908.url = (options?: RouteQueryOptions) => {
    return storeb7cc9fb23a4e987eaf19331eebe60908.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/portal/api/quota-early-leave'
*/
storeb7cc9fb23a4e987eaf19331eebe60908.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb7cc9fb23a4e987eaf19331eebe60908.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/portal/api/quota-early-leave'
*/
const storeb7cc9fb23a4e987eaf19331eebe60908Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb7cc9fb23a4e987eaf19331eebe60908.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalQuotaEarlyLeaveController::store
* @see app/Http/Controllers/Api/PortalQuotaEarlyLeaveController.php:16
* @route '/portal/api/quota-early-leave'
*/
storeb7cc9fb23a4e987eaf19331eebe60908Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb7cc9fb23a4e987eaf19331eebe60908.url(options),
    method: 'post',
})

storeb7cc9fb23a4e987eaf19331eebe60908.form = storeb7cc9fb23a4e987eaf19331eebe60908Form

export const store = {
    '/api/mobile/v1/portal/quota-early-leave': storec14634ca5f6fc10185d9374ec24130af,
    '/portal/api/quota-early-leave': storeb7cc9fb23a4e987eaf19331eebe60908,
}

const PortalQuotaEarlyLeaveController = { store }

export default PortalQuotaEarlyLeaveController