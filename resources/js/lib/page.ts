/** One page of a table, with the rows of the screen. */
export type Page<T> = Omit<App.Data.Support.PageData, 'rows'> & { rows: T[] };

export type Option = App.Data.Support.OptionData;
