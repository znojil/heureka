# Znojil Heureka

[![Latest Stable Version](https://img.shields.io/packagist/v/znojil/heureka)](https://packagist.org/packages/znojil/heureka)
[![PHP Version Require](https://img.shields.io/packagist/dependency-v/znojil/heureka/php)](https://packagist.org/packages/znojil/heureka)
[![License](https://img.shields.io/packagist/l/znojil/heureka)](LICENSE)
[![Tests](https://github.com/znojil/heureka/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/znojil/heureka/actions/workflows/tests.yml)

A simple and modern PHP library for communicating with the Heureka API.

The library covers services for fetching reviews, the category tree, and the `Verified by Customers` (Ověřeno zákazníky) service.

## 🌐 Supported Regions

This library supports the following regions:
- Heureka.cz
- Heureka.sk

## 🔑 Service Activation

To use the `Verified by Customers` (Ověřeno zákazníky) service, you must first [activate it here](https://sluzby.heureka.cz/napoveda/overeno-jak-aktivovat/).

## 🚀 Installation

Install the library using Composer:

```bash
composer require znojil/heureka
```

## 📖 Usage

### 1. Client Initialization

First, you need to create a client instance. The client requires a region (`.cz` or `.sk`) and an [API key](https://sluzby.heureka.cz/sluzby/certifikat-spokojenosti/) for services that need authentication.

```php
use Znojil\Heureka\Client;
use Znojil\Heureka\Enum\Region;

// For Heureka.cz
$clientCz = new Client(Region::Cz, 'YOUR_API_KEY_FOR_CZ');

// For Heureka.sk
$clientSk = new Client(Region::Sk, 'YOUR_API_KEY_FOR_SK');
```

### 2. Using a Custom HTTP Client

By default the library uses [znojil/http](https://github.com/znojil/http). You can inject your own implementation as the third argument to the `Client` constructor. It must implement the `Znojil\Heureka\Http\Client` interface.

```php
use Znojil\Heureka\Client;
use Znojil\Heureka\Enum\Region;
use Znojil\Heureka\Http\Client as HeurekaHttpClient;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

// A custom HTTP client implementation example
class MyCustomHttpClient implements HeurekaHttpClient{
	public function send(string $method, UriInterface|string $uri, array $headers = [], mixed $data = null, array $options = []): ResponseInterface{
		// your implementation
	}
}

$customHttpClient = new MyCustomHttpClient;
$client = new Client(Region::Cz, 'YOUR_API_KEY', $customHttpClient);
```

Your implementation must return the response for any status code - the library turns error statuses (4xx, 5xx) into its own exceptions, so do not throw on them. `$data` is JSON-encoded when the `Content-Type` header is JSON and form-encoded otherwise (an empty array then means no content); `null` means no content. String keys in `$options` are transport-agnostic options defined by this library - your implementation must honor them and reject any other string key with an exception. This library defines them in the `Znojil\Heureka\Http\Option` enum (e.g. `Option::Timeout` - the ShopCertification order log request sets a short timeout). Integer keys are raw `CURLOPT_*` constants - non-cURL implementations must reject them with an exception rather than silently ignore them, so that a consumer never ends up with options that silently don't apply.

### 3. Fetching the Category Tree

This service does not require an API key.

```php
use Znojil\Heureka\Feed\Request\GetCategoryTreeRequest;

$request = new GetCategoryTreeRequest;
$categoryTreeCollection = $clientCz->send($request);

foreach($categoryTreeCollection as $tree){
	$tree; // CategoryTreeDTO
}
```

### 4. Fetching Shop Reviews

This service requires an API key. The response is an array of `ShopReviewDTO` objects.

```php
use Znojil\Heureka\Feed\Request\GetShopReviewsRequest;

$request = new GetShopReviewsRequest;
$reviews = $clientCz->send($request);

foreach($reviews as $review){
	$review; // ShopReviewDTO
}
```

### 5. Fetching Product Reviews

This service requires an API key. You can optionally set a date from which to fetch the reviews. The response is an array of `ProductReviewDTO` objects.

```php
use Znojil\Heureka\Feed\Request\GetProductReviewsRequest;

// Without a date filter
$requestAll = new GetProductReviewsRequest;
$allReviews = $clientCz->send($requestAll);

// Only reviews since yesterday
$yesterday = new \DateTimeImmutable('yesterday');
$requestSince = new GetProductReviewsRequest($yesterday);
$recentReviews = $clientCz->send($requestSince);
```

### 6. Sending an Order (Verified by Customers)

This service sends order information to the `Verified by Customers` (Ověřeno zákazníky) system. It requires an API key and uses the new v2 API.

```php
use Znojil\Heureka\ShopCertification\LogOrderDTO;
use Znojil\Heureka\ShopCertification\OrderLogRequest;

// 1. Create a DTO with the order data
$orderDto = new LogOrderDTO(
	email: 'customer@email.com',
	orderId: 'ORD2024001',
	productItemIds: ['AB-123', 'CD-456']
);

// 2. Create the request and send it
$request = new OrderLogRequest($orderDto);
$response = $clientCz->send($request);

if($response->isSuccessful()){
	echo "Order was successfully logged.";
}
```

> For more details, see the official [Heureka 'Verified by Customers' documentation](https://github.com/heureka/overeno-zakazniky/blob/30eb6f7ab47ee3068f71efbdbde4a0d4b019a0a2/docs/api-documentation-en.md).

## ⚠️ Error Handling

The client throws exceptions to help you identify the issue:

- `Znojil\Heureka\Exception\ClientException`: For client-side errors (HTTP 4xx).
- `Znojil\Heureka\Exception\ServerException`: For server-side errors (HTTP 5xx).
- `Znojil\Heureka\Exception\ResponseException`: For other unsuccessful HTTP responses. It is the base class of all exceptions that carry an API response, so they all provide `statusCode` and the raw `responseBody`.
- `Znojil\Heureka\Exception\JsonResponseException`: When the ShopCertification response body is not valid JSON or not a JSON object or array (subtype of `UnexpectedResponseException`).
- `Znojil\Heureka\Exception\XmlResponseException`: When a feed response body cannot be parsed as XML (subtype of `UnexpectedResponseException`).
- `Znojil\Heureka\Exception\UnexpectedResponseException`: When a successful response body does not match the expected shape (e.g. a missing or mistyped field). The original error, if any, is available as `getPrevious()`.
- `Znojil\Heureka\Exception\LogicException`: If you try to call a service that requires an API key without one being set.
- `Znojil\Heureka\Exception\InvalidArgumentException`: For unknown HTTP client option keys.

```php
use Znojil\Heureka\Exception\ClientException;
use Znojil\Heureka\Exception\ResponseException;
use Znojil\Heureka\Exception\ServerException;

try{
	$response = $client->send(new OrderLogRequest($orderDto));
}catch(ClientException $e){
	// HTTP client error (4xx)
	echo $e->getMessage(); // error details from Heureka
	echo $e->getCode(); // HTTP status code
}catch(ServerException $e){
	// Heureka server error (5xx)
}catch(ResponseException $e){
	// any other unsuccessful or unexpected response
}
```

> All exceptions thrown by the library implement the `Znojil\Heureka\Exception\Exception` marker interface, so a single catch can cover them all.

## 📄 License
This library is open-source software licensed under the [MIT license](https://choosealicense.com/licenses/mit/).
