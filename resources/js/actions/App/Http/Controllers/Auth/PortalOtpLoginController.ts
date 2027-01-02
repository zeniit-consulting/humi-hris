import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/portal/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::create
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:27
* @route '/portal/login'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::loginWithWhatsApp
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:140
* @route '/portal/login/authenticate'
*/
export const loginWithWhatsApp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: loginWithWhatsApp.url(options),
    method: 'post',
})

loginWithWhatsApp.definition = {
    methods: ["post"],
    url: '/portal/login/authenticate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::loginWithWhatsApp
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:140
* @route '/portal/login/authenticate'
*/
loginWithWhatsApp.url = (options?: RouteQueryOptions) => {
    return loginWithWhatsApp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::loginWithWhatsApp
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:140
* @route '/portal/login/authenticate'
*/
loginWithWhatsApp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: loginWithWhatsApp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::loginWithWhatsApp
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:140
* @route '/portal/login/authenticate'
*/
const loginWithWhatsAppForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: loginWithWhatsApp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::loginWithWhatsApp
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:140
* @route '/portal/login/authenticate'
*/
loginWithWhatsAppForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: loginWithWhatsApp.url(options),
    method: 'post',
})

loginWithWhatsApp.form = loginWithWhatsAppForm

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
export const showForgotPassword = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showForgotPassword.url(options),
    method: 'get',
})

showForgotPassword.definition = {
    methods: ["get","head"],
    url: '/portal/forgot-password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
showForgotPassword.url = (options?: RouteQueryOptions) => {
    return showForgotPassword.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
showForgotPassword.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showForgotPassword.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
showForgotPassword.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showForgotPassword.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
const showForgotPasswordForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showForgotPassword.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
showForgotPasswordForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showForgotPassword.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::showForgotPassword
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:38
* @route '/portal/forgot-password'
*/
showForgotPasswordForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showForgotPassword.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showForgotPassword.form = showForgotPasswordForm

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::sendPasswordResetLink
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
export const sendPasswordResetLink = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sendPasswordResetLink.url(options),
    method: 'post',
})

sendPasswordResetLink.definition = {
    methods: ["post"],
    url: '/portal/forgot-password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::sendPasswordResetLink
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
sendPasswordResetLink.url = (options?: RouteQueryOptions) => {
    return sendPasswordResetLink.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::sendPasswordResetLink
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
sendPasswordResetLink.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sendPasswordResetLink.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::sendPasswordResetLink
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
const sendPasswordResetLinkForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sendPasswordResetLink.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PortalOtpLoginController::sendPasswordResetLink
* @see app/Http/Controllers/Auth/PortalOtpLoginController.php:49
* @route '/portal/forgot-password'
*/
sendPasswordResetLinkForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sendPasswordResetLink.url(options),
    method: 'post',
})

sendPasswordResetLink.form = sendPasswordResetLinkForm

const PortalOtpLoginController = { create, loginWithWhatsApp, showForgotPassword, sendPasswordResetLink }

export default PortalOtpLoginController