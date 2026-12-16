import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::send
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:14
* @route '/settings/push-notification/test'
*/
export const send = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/settings/push-notification/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::send
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:14
* @route '/settings/push-notification/test'
*/
send.url = (options?: RouteQueryOptions) => {
    return send.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::send
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:14
* @route '/settings/push-notification/test'
*/
send.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::send
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:14
* @route '/settings/push-notification/test'
*/
const sendForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::send
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:14
* @route '/settings/push-notification/test'
*/
sendForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

send.form = sendForm

const PushNotificationTestController = { send }

export default PushNotificationTestController