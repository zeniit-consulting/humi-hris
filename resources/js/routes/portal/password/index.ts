import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
export const request = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: request.url(options),
    method: 'get',
})

request.definition = {
    methods: ["get","head"],
    url: '/portal/forgot-password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
request.url = (options?: RouteQueryOptions) => {
    return request.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
request.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: request.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
request.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: request.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
const requestForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: request.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
requestForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: request.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::request
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
requestForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: request.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

request.form = requestForm

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::email
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
export const email = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: email.url(options),
    method: 'post',
})

email.definition = {
    methods: ["post"],
    url: '/portal/forgot-password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::email
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
email.url = (options?: RouteQueryOptions) => {
    return email.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::email
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
email.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: email.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::email
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
const emailForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: email.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::email
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
emailForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: email.url(options),
    method: 'post',
})

email.form = emailForm

const password = {
    request: Object.assign(request, request),
    email: Object.assign(email, email),
}

export default password