{
  description = "UntangleDev laravel-sessions development shell";

  inputs = {
    nixpkgs.url = "github:NixOS/nixpkgs/nixos-24.05";
    flake-utils.url = "github:numtide/flake-utils";
  };

  outputs = { self, nixpkgs, flake-utils }:
    flake-utils.lib.eachDefaultSystem (system:
      let
        pkgs = import nixpkgs { inherit system; };
        php = pkgs.php82.withExtensions ({ enabled, all }:
          enabled ++ [ all.pdo all.pdo_sqlite all.mbstring all.openssl ]
        );
      in
      {
        devShells.default = pkgs.mkShell {
          packages = [
            php
            pkgs.php82Packages.composer
            pkgs.sqlite
          ];
        };
      }
    );
}
