import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
export const midtrans = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: midtrans.url(options),
    method: 'post',
})

midtrans.definition = {
    methods: ["post"],
    url: '/api/webhooks/midtrans',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
midtrans.url = (options?: RouteQueryOptions) => {
    return midtrans.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
midtrans.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: midtrans.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
const midtransForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: midtrans.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
midtransForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: midtrans.url(options),
    method: 'post',
})

midtrans.form = midtransForm

/**
* @see \App\Http\Controllers\Api\SumopodWebhookController::__invoke
* @see app/Http/Controllers/Api/SumopodWebhookController.php:19
* @route '/api/webhooks/sumopod'
*/
export const sumopod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sumopod.url(options),
    method: 'post',
})

sumopod.definition = {
    methods: ["post"],
    url: '/api/webhooks/sumopod',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SumopodWebhookController::__invoke
* @see app/Http/Controllers/Api/SumopodWebhookController.php:19
* @route '/api/webhooks/sumopod'
*/
sumopod.url = (options?: RouteQueryOptions) => {
    return sumopod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SumopodWebhookController::__invoke
* @see app/Http/Controllers/Api/SumopodWebhookController.php:19
* @route '/api/webhooks/sumopod'
*/
sumopod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sumopod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SumopodWebhookController::__invoke
* @see app/Http/Controllers/Api/SumopodWebhookController.php:19
* @route '/api/webhooks/sumopod'
*/
const sumopodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sumopod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SumopodWebhookController::__invoke
* @see app/Http/Controllers/Api/SumopodWebhookController.php:19
* @route '/api/webhooks/sumopod'
*/
sumopodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sumopod.url(options),
    method: 'post',
})

sumopod.form = sumopodForm

/**
* @see \App\Http\Controllers\Api\TelegramWebhookController::telegram
* @see app/Http/Controllers/Api/TelegramWebhookController.php:32
* @route '/api/webhooks/telegram'
*/
export const telegram = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: telegram.url(options),
    method: 'post',
})

telegram.definition = {
    methods: ["post"],
    url: '/api/webhooks/telegram',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\TelegramWebhookController::telegram
* @see app/Http/Controllers/Api/TelegramWebhookController.php:32
* @route '/api/webhooks/telegram'
*/
telegram.url = (options?: RouteQueryOptions) => {
    return telegram.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\TelegramWebhookController::telegram
* @see app/Http/Controllers/Api/TelegramWebhookController.php:32
* @route '/api/webhooks/telegram'
*/
telegram.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: telegram.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\TelegramWebhookController::telegram
* @see app/Http/Controllers/Api/TelegramWebhookController.php:32
* @route '/api/webhooks/telegram'
*/
const telegramForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: telegram.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\TelegramWebhookController::telegram
* @see app/Http/Controllers/Api/TelegramWebhookController.php:32
* @route '/api/webhooks/telegram'
*/
telegramForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: telegram.url(options),
    method: 'post',
})

telegram.form = telegramForm

const webhooks = {
    midtrans: Object.assign(midtrans, midtrans),
    sumopod: Object.assign(sumopod, sumopod),
    telegram: Object.assign(telegram, telegram),
}

export default webhooks