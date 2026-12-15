# LaunchDarkly Server-side SDK for PHP

[![Run CI](https://github.com/launchdarkly/php-server-sdk/actions/workflows/ci.yml/badge.svg)](https://github.com/launchdarkly/php-server-sdk/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/launchdarkly/server-sdk.svg?style=flat-square)](https://packagist.org/packages/launchdarkly/server-sdk)
[![Documentation](https://img.shields.io/static/v1?label=GitHub+Pages&message=API+reference&color=00add8)](https://launchdarkly.github.io/php-server-sdk)

## LaunchDarkly overview

[LaunchDarkly](https://launchdarkly.com/?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme) is a feature management platform that serves trillions of feature flags daily to help teams build better software, faster. [Get started](https://launchdarkly.com/docs/home/getting-started?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme) using LaunchDarkly today!
 
[![Twitter Follow](https://img.shields.io/twitter/follow/launchdarkly.svg?style=social&label=Follow&maxAge=2592000)](https://twitter.com/intent/follow?screen_name=launchdarkly)

## Supported PHP versions

While this version of the LaunchDarkly SDK requires PHP 8.2 or later, you should use the latest patched version of a supported PHP release.

## Getting started

Refer to the [SDK reference guide](https://launchdarkly.com/docs/sdk/server-side/php?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme) for instructions on getting started with using the SDK.

## Learn more

Read our [documentation](https://launchdarkly.com/docs/home?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme) for in-depth instructions on configuring and using LaunchDarkly. You can also head straight to the [complete reference guide for this SDK](https://launchdarkly.com/docs/sdk/server-side/php?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme).

The authoritative description of all types, properties, and methods is in the [generated API documentation](http://launchdarkly.github.io/php-server-sdk/).

## Testing

We run integration tests for all our SDKs using a centralized test harness. This approach gives us the ability to test for consistency across SDKs, as well as test networking behavior in a long-running application. These tests cover each method in the SDK, and verify that event sending, flag evaluation, stream reconnection, and other aspects of the SDK all behave correctly.

## Contributing

We encourage pull requests and other contributions from the community. Check out our [contributing guidelines](CONTRIBUTING.md) for instructions on how to contribute to this SDK.

## About LaunchDarkly

* LaunchDarkly is a continuous delivery platform that provides feature flags as a service and allows developers to iterate quickly and safely. We allow you to easily flag your features and manage them from the LaunchDarkly dashboard.  With LaunchDarkly, you can:
    * Roll out a new feature to a subset of your users (like a group of users who opt-in to a beta tester group), gathering feedback and bug reports from real-world use cases.
    * Gradually roll out a feature to an increasing percentage of users, and track the effect that the feature has on key metrics (for instance, how likely is a user to complete a purchase if they have feature A versus feature B?).
    * Turn off a feature that you realize is causing performance problems in production, without needing to re-deploy, or even restart the application with a changed configuration file.
    * Grant access to certain features based on user attributes, like payment plan (eg: users on the ‘gold’ plan get access to more features than users in the ‘silver’ plan). Disable parts of your application to facilitate maintenance, without taking everything offline.
* LaunchDarkly provides feature flag SDKs for a wide variety of languages and technologies. Read [our documentation](https://launchdarkly.com/docs/sdk?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme) for a complete list.
* Explore LaunchDarkly
    * [launchdarkly.com](https://launchdarkly.com/?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme "LaunchDarkly Main Website") for more information
    * [docs.launchdarkly.com](https://launchdarkly.com/docs/home?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme  "LaunchDarkly Documentation") for our documentation and SDK reference guides
    * [apidocs.launchdarkly.com](https://apidocs.launchdarkly.com/  "LaunchDarkly API Documentation") for our API documentation
    * [blog.launchdarkly.com](https://launchdarkly.com/blog?utm_source=github&utm_medium=sdk_readme&utm_campaign=devrel&utm_term=php_server_sdk&utm_content=php_server_sdk_readme  "LaunchDarkly Blog Documentation") for the latest product updates
