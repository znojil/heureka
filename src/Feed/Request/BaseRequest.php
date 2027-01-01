<?php
declare(strict_types=1);

namespace Znojil\Heureka\Feed\Request;

use Znojil\Heureka\Exception;
use Znojil\Heureka\Http\Request;

/**
 * @template T
 * @implements Request<T>
 */
abstract class BaseRequest implements Request{

	public function onApi(): bool{
		return false;
	}

	public function getMethod(): string{
		return 'GET';
	}

	public function getHeaders(): array{
		return [];
	}

	public function getData(): array{
		return [];
	}

	public function getHttpClientOptions(): array{
		return [];
	}

	/**
	 * @throws Exception\XmlResponseException if the body cannot be parsed as XML
	 */
	protected function getXmlFromResponseBody(\Psr\Http\Message\StreamInterface $stream): \SimpleXMLElement{
		$body = (string) $stream;

		$xml = @simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NOCDATA);
		if($xml === false){
			throw new Exception\XmlResponseException(
				"Failed to parse XML for URN '" . $this->getUrn() . "'. Body starts with:\n" . mb_substr($body, 0, 100),
				responseBody: $body
			);
		}

		return $xml;
	}

	/**
	 * @throws Exception\UnexpectedValueException if the timestamp is invalid
	 */
	protected function createDatetimeFromUnixTimestamp(string $timestamp): \DateTimeImmutable{
		$date = \DateTimeImmutable::createFromFormat('U', trim($timestamp));
		if($date === false){
			throw new Exception\UnexpectedValueException("Invalid timestamp '$timestamp'.");
		}

		return $date->setTimezone(new \DateTimeZone(date_default_timezone_get()));
	}

}
