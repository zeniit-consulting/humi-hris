import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::test
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:16
* @route '/settings/push-notification/test'
*/
export const test = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

test.definition = {
    methods: ["post"],
    url: '/settings/push-notification/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::test
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:16
* @route '/settings/push-notification/test'
*/
test.url = (options?: RouteQueryOptions) => {
    return test.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::test
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:16
* @route '/settings/push-notification/test'
*/
test.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::test
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:16
* @route '/settings/push-notification/test'
*/
const testForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: test.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PushNotificationTestController::test
* @see app/Http/Controllers/Settings/PushNotificationTestController.php:16
* @route '/settings/push-notification/test'
*/
testForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: test.url(options),
    method: 'post',
})

test.form = testForm

const pushNotification = {
    test: Object.assign(test, test),
}

export default pushNotification