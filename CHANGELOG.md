2.4.0
=====

* (improvement) Require Symfony 8.1+ and PHP 8.5+.
* (improvement) Move `symfony/http-kernel` to dev dependencies, as it is only used in tests.
* (improvement) Type bundles as `Symfony\Component\DependencyInjection\Kernel\BundleInterface`.
* (feature) Add `TagIndexFromStaticMethodPass` as replacement for the deprecated `defaultIndexMethod` of tagged locators / iterators.


2.3.2
=====

* (improvement) Add support for Symfony 8
* (improvement) Require PHP 8.4


2.3.1
=====

* (improvement) Properly set up `Extension::getConfiguration()` for the extensions.
* (improvement) Require Symfony 7.1.


2.3.0
=====

* (feature) Add proper types for configurable bundle extension.
* (internal) Update CI.
* (improvement) Require Symfony 7 and PHP 8.3+


2.2.0
=====

* (feature) Allow Symfony 7+ and `21torr/rad` 3+.
* (improvement) Require PHP 8.2+
* (internal) Update CI.


2.1.2
=====

*   (improvement) Allow Symfony v6.


2.1.1
=====

*   (improvement) Allow PHP 8.0


2.1.0
=====

*   (feature) Add proper autogeneration of aliases in `BundleExtension`.


2.0.0
=====

*   (bc) Rename main namespace to match bundle name.


1.0.1
=====

*   (improvement) Rename bundle.
*   (internal) Use tabs instead of spaces.


1.0.0
=====

Initial implementation `\o/`
