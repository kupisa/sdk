# Building for the Kupiša platform

Kupiša is a multi-site platform built on PHP 8.4 and Yii2: one server serves many sites, and every site picks a
theme and enables modules. This repository holds the themes and the modules made for particular sites. You do not
see the code of the platform; what you may build on is in the SDK, in the directory of this file:

- `docs/theme.md`: how a theme is built. Read it before you write or change a theme.
- `docs/module.md`: how a module is built. Read it before you write or change a module.
- `docs/blocks.md`: how a block is built. Read it before you write or change a block.
- `docs/shop.md`: the shop, a core module of the platform, and how a module or a theme builds on it. Read it
  before you write anything that touches the products, the cart or the orders, and only for a site that has
  the shop (see below).
- `docs/content.md`: how the content of a site (its pages, menus, terms, pictures and areas) is written as files
  in `content/`. Read it before you write or change content.
- `examples/themes/starter/`: a small, complete theme. A new theme starts as a copy of it.
- `examples/content/`: a small, complete package of content.
- `reference/content.json`: what content is written with, as data: every block of the platform and of its
  modules with its values, the areas, the kinds of pages and the taxonomies.
- `stubs/`: the public classes of the platform, by namespace (`stubs/frontend/blocks/Block.php` is
  `frontend\blocks\Block`), the shop among them (`stubs/modules/shop/`). The comments and the signatures are real; the bodies of the methods are left out,
  so an empty method does not mean it does nothing.
- `frontend/`: the views of the site and of its blocks as the platform draws them, and its design tokens
  (`frontend/public/css/src/_tokens.scss`).
- `modules/shop/`: the views of the shop on the site and its stylesheet, which a theme replaces and styles.

`stubs/`, `examples/`, `reference/`, `frontend/` and `modules/` come from the platform. Read them, never edit
them.

## The sites this repository is for

`.kupisa.json` in the root of this repository lists the sites the developer connected (`vendor/bin/kupisa
connect`), each by its host name with what it is: its `uid`, `name`, `region`, `language`, `theme` and the
`modules` it enabled, the `core` ones (`shop`) and the `regular` ones; `current` names the selected site. Read
it before you build anything, and build for what the site has:

- **The shop only where the site has it.** Use the shop (a class of `modules\shop\…`, a hook of the shop, the
  products or prices in a block) only when the `core` modules of the selected site name `shop`. When they do
  not, build nothing around it, and tell the developer the site is no shop. A theme or a module that uses the
  shop names it in `requires()` (`['shop']`), so it is never given to a site without it; see `docs/shop.md`.
- A module that builds on another module names it in `requires()` the same way, and is offered only to a site
  that has it.
- The texts are translated into the `language` of the site (see "Rules of the code" below).
- The file may be out of date: `vendor/bin/kupisa info` asks the selected site again and writes the file. Run it
  when what you read there does not match what you are told.
- With no `.kupisa.json`, no site is connected yet: ask the developer what the site is.

When you create a module, ask the developer whether it is made for particular sites or for every site it suits.
For particular sites, make it `Visibility::Private` and name the `uid` of each of them in `sites()` right away
(see `docs/module.md`).

## What you may use

- Only the classes in `stubs/` and Yii2 itself. A class of the platform that has no stub is not public: do not
  call it, even when a view in `frontend/` or a comment names it. When a task needs something the stubs do not
  offer, say so instead of guessing.
- A theme or a module never touches the database schema, the configuration of the platform or the files of
  another theme or module.

## Where code goes

- A theme lives in `themes/<name>/` of this repository, with a `Theme` class in it that extends `themes\Theme`.
- A module lives in `modules/<name>/` of this repository, with a `Module` class in it that extends
  `modules\Module`, never `yii\base\Module`: the platform does not load a module that does not. A module for a
  site is made only here, never anywhere else.
- A kind of page the theme needs (the daily programme of a kindergarten, the menus of a restaurant), with its
  categories or tags, belongs to the theme itself, in its `models/`, with its list and its page in the views of
  the theme (see "A kind of page of its own" in `docs/theme.md`); a module is made for it only when the site keeps
  it whatever its theme.
- The content of the site lives in `content/` of this repository, as the package `docs/content.md` describes. A
  repository whose theme serves several sites keeps a package per site, `content/<package>/` (`content/sk/`):
  `vendor/bin/kupisa info` names the one of the selected site, and the `content` commands work on it only.
- The namespace of a class is its path from the `sites` directory of the platform, which this repository is
  cloned into. The `AGENTS.md` of this repository names the prefix: with the prefix `sites\acme`, the theme
  `paris` is `sites\acme\themes\paris\Theme` in `themes/paris/Theme.php`, and the module `realizations` is
  `sites\acme\modules\realizations\Module` in `modules/realizations/Module.php`.
- The name of a theme or a module is the name of its directory: lowercase letters and digits only, and unique on
  the whole server, so a theme and a module never share one. It may not be the name of a theme or a module of the
  platform (`default`, `starter`, `dental`,
  `construction`, `craftsman`, `realestate`, `realify`, `shop`, `blog`, `seo`, `form`, `cookie`, ...): pick
  a name of the client or the project.

## Rules of the code

- **English only.** Code, comments, the names of files and the source of every text are in English.
- **Translate every text.** A text shown to a person goes through `Yii::t('<name>', '...')`, with the name of
  the theme or the module as the category, and gets its translation in `messages/<language>/<name>.php` in the
  same change, for every language the site has (see `docs/theme.md`, `docs/module.md`).
- **Readable first.** Prefer the plain solution Yii2 already has. Every class and every method has a comment
  that says what it is for, as the example theme does.
- **Views carry no logic.** A view only echoes, with `if` and `foreach`, what its block or controller passes.
  It declares every variable it gets in a `@var` comment at its top, and encodes every value it prints
  (`Html::encode()`).
- **Styles build on the tokens.** `public/theme.css` gives the design tokens other values and styles what the
  theme adds, with the tokens (`var(--color-primary)`, `var(--space-3)`), never a colour or a size of its own
  outside `:root`. Sizes are in `rem`. One class per selector where it can be; the class of a block is
  `block-<name>`. The site loads no CSS framework and no JavaScript library, and a theme adds none.
- **Layout:** arrays over several lines have one element per line, a trailing comma and their `=>` in one
  column; assignments that follow one another align their `=`; a block (`if`, `foreach`) has a blank line
  before and after it; a line stays under 120 characters.

## Checking your work

- `vendor/bin/phpstan` checks the code against the stubs: a call to something the platform does not offer
  fails. Run it after every change and leave it without errors.
- The theme or the module itself is seen on a site of the platform once it is uploaded; you cannot run it here.
  Say what you could not check.
- Uploading is the developer's to do, with `vendor/bin/kupisa push` or `vendor/bin/kupisa dev` (see the
  `README.md` of the SDK). Never run them unless you are asked to: they change a site right away.
- The same goes for the content: `vendor/bin/kupisa content/push` changes the pages of a site right away, and
  `content/pull` replaces the package in `content/`. When you are asked to push content, run it with `--dry-run`
  first and read what it would do; never add `--delete` unless you are asked to. A push that reports errors
  changed nothing: fix the files it names and push again.
