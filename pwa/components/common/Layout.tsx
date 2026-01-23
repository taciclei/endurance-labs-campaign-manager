import {type ReactNode} from "react";

export const Layout = ({ children }: { children: ReactNode }) => {
  return (
      <>
        {/* TODO: Add Endurance Labs Campaign Manager header/navigation if needed */}
        {children}
      </>
  );
};
