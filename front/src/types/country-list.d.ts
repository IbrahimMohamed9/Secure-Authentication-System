declare module "country-list" {
  interface Country {
    code: string;
    name: string;
  }

  interface CountryList {
    getData: () => Country[];
    getCode: (name: string) => string | undefined;
    getName: (code: string) => string | undefined;
    getCodeList: () => Record<string, string>;
    getNameList: () => Record<string, string>;
  }

  const countryList: CountryList;
  export default countryList;
}
