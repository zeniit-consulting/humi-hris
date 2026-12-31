import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
import bankAccount from './bank-account'
import password from './password'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/portal/api/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::show
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:26
* @route '/portal/api/profile'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::update
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:92
* @route '/portal/api/profile'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/portal/api/profile',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::update
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:92
* @route '/portal/api/profile'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::update
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:92
* @route '/portal/api/profile'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::update
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:92
* @route '/portal/api/profile'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::update
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:92
* @route '/portal/api/profile'
*/
updateForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::enrollFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:197
* @route '/portal/api/profile/enroll-face'
*/
export const enrollFace = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enrollFace.url(options),
    method: 'post',
})

enrollFace.definition = {
    methods: ["post"],
    url: '/portal/api/profile/enroll-face',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::enrollFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:197
* @route '/portal/api/profile/enroll-face'
*/
enrollFace.url = (options?: RouteQueryOptions) => {
    return enrollFace.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::enrollFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:197
* @route '/portal/api/profile/enroll-face'
*/
enrollFace.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enrollFace.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::enrollFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:197
* @route '/portal/api/profile/enroll-face'
*/
const enrollFaceForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enrollFace.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::enrollFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:197
* @route '/portal/api/profile/enroll-face'
*/
enrollFaceForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enrollFace.url(options),
    method: 'post',
})

enrollFace.form = enrollFaceForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
export const deleteFace = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteFace.url(options),
    method: 'delete',
})

deleteFace.definition = {
    methods: ["delete","post"],
    url: '/portal/api/profile/delete-face',
} satisfies RouteDefinition<["delete","post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
deleteFace.url = (options?: RouteQueryOptions) => {
    return deleteFace.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
deleteFace.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteFace.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
deleteFace.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteFace.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
const deleteFaceForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteFace.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
deleteFaceForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteFace.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ProfileController::deleteFace
* @see app/Http/Controllers/Api/Mobile/V1/ProfileController.php:250
* @route '/portal/api/profile/delete-face'
*/
deleteFaceForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteFace.url(options),
    method: 'post',
})

deleteFace.form = deleteFaceForm

const profile = {
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    bankAccount: Object.assign(bankAccount, bankAccount),
    password: Object.assign(password, password),
    enrollFace: Object.assign(enrollFace, enrollFace),
    deleteFace: Object.assign(deleteFace, deleteFace),
}

export default profile