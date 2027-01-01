# `customers->transferSepaMandate()`

Transfer the SEPA mandate of a customer to another payment provider.

The API answers with the customer ID and the mandate status only, so just `id`
and `paymentProviderMandateStatus` are set on the returned customer.

## Signature

```php
public function transferSepaMandate(int $id): Customer
```

## Parameters

| Name | Type | Required |
| --- | --- | --- |
| `$id` | `int` | yes |

## Returns

`Customer`

## Example

```php
use GoSuccess\Easybill\Client;

/** @var Client $client */
$result = $client->customers->transferSepaMandate(id: 123);
```
