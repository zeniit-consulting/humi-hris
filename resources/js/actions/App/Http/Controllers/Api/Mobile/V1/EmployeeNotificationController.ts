import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
const index8bcd12cee47beefa293eed7ad7ee4f65 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index8bcd12cee47beefa293eed7ad7ee4f65.url(options),
    method: 'get',
})

index8bcd12cee47beefa293eed7ad7ee4f65.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
index8bcd12cee47beefa293eed7ad7ee4f65.url = (options?: RouteQueryOptions) => {
    return index8bcd12cee47beefa293eed7ad7ee4f65.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
index8bcd12cee47beefa293eed7ad7ee4f65.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index8bcd12cee47beefa293eed7ad7ee4f65.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
index8bcd12cee47beefa293eed7ad7ee4f65.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index8bcd12cee47beefa293eed7ad7ee4f65.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
const index8bcd12cee47beefa293eed7ad7ee4f65Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index8bcd12cee47beefa293eed7ad7ee4f65.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
index8bcd12cee47beefa293eed7ad7ee4f65Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index8bcd12cee47beefa293eed7ad7ee4f65.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/api/mobile/v1/portal/notifications'
*/
index8bcd12cee47beefa293eed7ad7ee4f65Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index8bcd12cee47beefa293eed7ad7ee4f65.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index8bcd12cee47beefa293eed7ad7ee4f65.form = index8bcd12cee47beefa293eed7ad7ee4f65Form
/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
const index52a224d1a1693c618e7856c604d6ac24 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index52a224d1a1693c618e7856c604d6ac24.url(options),
    method: 'get',
})

index52a224d1a1693c618e7856c604d6ac24.definition = {
    methods: ["get","head"],
    url: '/portal/api/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
index52a224d1a1693c618e7856c604d6ac24.url = (options?: RouteQueryOptions) => {
    return index52a224d1a1693c618e7856c604d6ac24.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
index52a224d1a1693c618e7856c604d6ac24.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index52a224d1a1693c618e7856c604d6ac24.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
index52a224d1a1693c618e7856c604d6ac24.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index52a224d1a1693c618e7856c604d6ac24.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
const index52a224d1a1693c618e7856c604d6ac24Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index52a224d1a1693c618e7856c604d6ac24.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
index52a224d1a1693c618e7856c604d6ac24Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index52a224d1a1693c618e7856c604d6ac24.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::index
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:15
* @route '/portal/api/notifications'
*/
index52a224d1a1693c618e7856c604d6ac24Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index52a224d1a1693c618e7856c604d6ac24.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index52a224d1a1693c618e7856c604d6ac24.form = index52a224d1a1693c618e7856c604d6ac24Form

export const index = {
    '/api/mobile/v1/portal/notifications': index8bcd12cee47beefa293eed7ad7ee4f65,
    '/portal/api/notifications': index52a224d1a1693c618e7856c604d6ac24,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/api/mobile/v1/portal/notifications/{notification}/read'
*/
const read4dc39646c5d0a6511d253df5140ba430 = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read4dc39646c5d0a6511d253df5140ba430.url(args, options),
    method: 'post',
})

read4dc39646c5d0a6511d253df5140ba430.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/notifications/{notification}/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/api/mobile/v1/portal/notifications/{notification}/read'
*/
read4dc39646c5d0a6511d253df5140ba430.url = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: args.notification,
    }

    return read4dc39646c5d0a6511d253df5140ba430.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/api/mobile/v1/portal/notifications/{notification}/read'
*/
read4dc39646c5d0a6511d253df5140ba430.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read4dc39646c5d0a6511d253df5140ba430.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/api/mobile/v1/portal/notifications/{notification}/read'
*/
const read4dc39646c5d0a6511d253df5140ba430Form = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read4dc39646c5d0a6511d253df5140ba430.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/api/mobile/v1/portal/notifications/{notification}/read'
*/
read4dc39646c5d0a6511d253df5140ba430Form.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read4dc39646c5d0a6511d253df5140ba430.url(args, options),
    method: 'post',
})

read4dc39646c5d0a6511d253df5140ba430.form = read4dc39646c5d0a6511d253df5140ba430Form
/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/portal/api/notifications/{notification}/read'
*/
const readebd94f0c145be6b35de35b35928c21ee = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readebd94f0c145be6b35de35b35928c21ee.url(args, options),
    method: 'post',
})

readebd94f0c145be6b35de35b35928c21ee.definition = {
    methods: ["post"],
    url: '/portal/api/notifications/{notification}/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/portal/api/notifications/{notification}/read'
*/
readebd94f0c145be6b35de35b35928c21ee.url = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: args.notification,
    }

    return readebd94f0c145be6b35de35b35928c21ee.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/portal/api/notifications/{notification}/read'
*/
readebd94f0c145be6b35de35b35928c21ee.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readebd94f0c145be6b35de35b35928c21ee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/portal/api/notifications/{notification}/read'
*/
const readebd94f0c145be6b35de35b35928c21eeForm = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readebd94f0c145be6b35de35b35928c21ee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\EmployeeNotificationController::read
* @see app/Http/Controllers/Api/Mobile/V1/EmployeeNotificationController.php:22
* @route '/portal/api/notifications/{notification}/read'
*/
readebd94f0c145be6b35de35b35928c21eeForm.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readebd94f0c145be6b35de35b35928c21ee.url(args, options),
    method: 'post',
})

readebd94f0c145be6b35de35b35928c21ee.form = readebd94f0c145be6b35de35b35928c21eeForm

export const read = {
    '/api/mobile/v1/portal/notifications/{notification}/read': read4dc39646c5d0a6511d253df5140ba430,
    '/portal/api/notifications/{notification}/read': readebd94f0c145be6b35de35b35928c21ee,
}

const EmployeeNotificationController = { index, read }

export default EmployeeNotificationController