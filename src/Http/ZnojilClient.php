<?php
declare(strict_types=1);

namespace Znojil\Heureka\Http;

use Psr\Http\Message;
use Znojil\Http;

final class ZnojilClient implements Client{

	private readonly Http\Client $client;

	public function __construct(
		?Http\Client $client = null
	){
		$this->client = $client ?? new Http\Client;
	}

	public function send(string $method, string|Message\UriInterface $uri, array $headers = [], mixed $data = null, array $options = []): Message\ResponseInterface{
		return $this->client->sendRequest(
			(new Http\RequestFactory)->createRequest($method, $uri, $headers, $data === [] ? null : $data),
			$this->translateOptions($options)
		);
	}

	/**
	 * @param array<int|string, mixed> $options
	 * @return array<int, mixed>
	 */
	private function translateOptions(array $options): array{
		$translated = [];
		foreach($options as $key => $value){
			if(is_string($key)){
				$key = match(Option::tryFrom($key)){
					Option::Timeout => CURLOPT_TIMEOUT,
					null => throw new \Znojil\Heureka\Exception\InvalidArgumentException("Unknown HTTP client option '$key'.")
				};
			}

			$translated[$key] = $value;
		}

		return $translated;
	}

}
