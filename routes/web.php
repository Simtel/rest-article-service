<?php

/** @var Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

use Illuminate\Http\JsonResponse;
use Laravel\Lumen\Routing\Router;

$router->get('/', fn () => $router->app->version());

$router->group(['prefix' => 'api'], callback: static function () use ($router): void {
    $router->get('info', fn () => new JsonResponse(['info' => true], 200));
    $router->get('articles', ['as' => 'article.index', 'uses' => 'ArticleController@showlist']);
    $router->get(uri: 'articles/{id}', action: ['as' => 'article', 'uses' => 'ArticleController@show']);
    $router->post(uri: 'articles/list', action: ['as' => 'article.lists', 'uses' => 'ArticleController@showlist']);
    $router->post(uri: 'articles', action: ['as' => 'article.create', 'uses' => 'ArticleController@create']);
    $router->put(uri: 'articles/{id}', action: ['as' => 'article.update', 'uses' => 'ArticleController@update']);
    $router->delete(uri: 'articles/{id}', action: ['as' => 'article.delete', 'uses' => 'ArticleController@delete']);


    $router->post(uri: 'tags', action: ['as' => 'tag.create', 'uses' => 'TagController@create']);
    $router->put(uri: 'tags/{id}', action: ['as' => 'tag.update', 'uses' => 'TagController@update']);
    $router->get(uri: 'tags/{id}', action: ['as' => 'tag.show', 'uses' => 'TagController@show']);
    $router->get(uri: 'tags', action: ['as' => 'tag.index', 'uses' => 'TagController@index']);
    $router->delete(uri: 'tags/{id}', action: ['as' => 'tag.delete', 'uses' => 'TagController@delete']);
});
