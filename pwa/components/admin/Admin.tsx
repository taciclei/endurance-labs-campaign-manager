"use client";

import Head from "next/head";
import {useContext, useRef, useState} from "react";
import {type DataProvider, localStorageStore, CustomRoutes} from "react-admin";
import {signIn, useSession} from "next-auth/react";
import SyncLoader from "react-spinners/SyncLoader";
import {fetchHydra, HydraAdmin, hydraDataProvider, OpenApiAdmin, ResourceGuesser,} from "@api-platform/admin";
import { Resource } from "react-admin";
import { Route } from "react-router-dom";
import {
  RocketLaunch as CampaignIcon,
  Share as ChannelIcon,
  Apartment as CompanyIcon,
} from "@mui/icons-material";
import { ChannelList } from "../channels/ChannelList";
import { ChannelShow } from "../channels/ChannelShow";
import { CampaignList } from "../campaigns/CampaignList";
import { CampaignShow } from "../campaigns/CampaignShow";
import { CompanyList } from "../companies/CompanyList";
import { CompanyShow } from "../companies/CompanyShow";
import { CompanyCreate } from "../companies/CompanyCreate";
import { CompanyEdit } from "../companies/CompanyEdit";
import { ProfilePage } from "../profile/ProfilePage";
import { SettingsPage } from "../settings/SettingsPage";
import { Dashboard } from "../dashboard/Dashboard";
import {parseHydraDocumentation} from "@api-platform/api-doc-parser";

import {type Session} from "../../app/auth";
import DocContext from "../../components/admin/DocContext";
import authProvider from "../../components/admin/authProvider";
import Layout from "./layout/Layout";
import {ENTRYPOINT} from "../../config/entrypoint";
import i18nProvider from "./i18nProvider";

const apiDocumentationParser = (session: Session) => async () => {
  try {
    return await parseHydraDocumentation(ENTRYPOINT, {
      headers: {
        Authorization: `Bearer ${session?.accessToken}`,
      },
    });
  } catch (result) {
    // @ts-ignore
    const { api, response, status } = result;
    if (status !== 401 || !response) {
      throw result;
    }

    return {
      api,
      response,
      status,
    };
  }
};

const AdminAdapter = ({
  session,
  children,
}: {
  session: Session;
  children?: React.ReactNode | undefined;
}) => {
  // @ts-ignore
  const dataProvider = useRef<DataProvider>();
  const { docType } = useContext(DocContext);

  dataProvider.current = hydraDataProvider({
    entrypoint: ENTRYPOINT,
    httpClient: (url: URL, options = {}) =>
      fetchHydra(url, {
        ...options,
        headers: {
          Authorization: `Bearer ${session?.accessToken}`,
        },
      }),
    apiDocumentationParser: apiDocumentationParser(session),
  });

  return docType === "hydra" ? (
    <HydraAdmin
      requireAuth
      authProvider={authProvider}
      // @ts-ignore
      dataProvider={dataProvider.current}
      entrypoint={window.origin}
      i18nProvider={i18nProvider}
      layout={Layout}
      dashboard={Dashboard}
    >
      <Resource
        name="admin/campaigns"
        list={CampaignList}
        show={CampaignShow}
        icon={CampaignIcon}
        options={{ label: "Campagnes" }}
      />
      <Resource
        name="admin/channels"
        list={ChannelList}
        show={ChannelShow}
        icon={ChannelIcon}
        options={{ label: "Canaux de diffusion" }}
      />
      <Resource
        name="companies"
        list={CompanyList}
        show={CompanyShow}
        create={CompanyCreate}
        edit={CompanyEdit}
        icon={CompanyIcon}
        options={{ label: "Entreprises" }}
      />
      <CustomRoutes>
        <Route path="/profile" element={<ProfilePage />} />
        <Route path="/settings" element={<SettingsPage />} />
      </CustomRoutes>
      {!!children && children}
    </HydraAdmin>
  ) : (
    <OpenApiAdmin
      requireAuth
      authProvider={authProvider}
      // @ts-ignore
      dataProvider={dataProvider.current}
      entrypoint={window.origin}
      docEntrypoint={`${window.origin}/docs.json`}
      i18nProvider={i18nProvider}
      layout={Layout}
      dashboard={Dashboard}
    >
      <Resource
        name="admin/campaigns"
        list={CampaignList}
        show={CampaignShow}
        icon={CampaignIcon}
        options={{ label: "Campagnes" }}
      />
      <Resource
        name="admin/channels"
        list={ChannelList}
        show={ChannelShow}
        icon={ChannelIcon}
        options={{ label: "Canaux de diffusion" }}
      />
      <Resource
        name="companies"
        list={CompanyList}
        show={CompanyShow}
        create={CompanyCreate}
        edit={CompanyEdit}
        icon={CompanyIcon}
        options={{ label: "Entreprises" }}
      />
      <CustomRoutes>
        <Route path="/profile" element={<ProfilePage />} />
        <Route path="/settings" element={<SettingsPage />} />
      </CustomRoutes>
      {!!children && children}
    </OpenApiAdmin>
  );
};

const store = localStorageStore();

const AdminWithContext = ({ session }: { session: Session }) => {
  const [docType, setDocType] = useState(
    store.getItem<string>("docType", "hydra")
  );

  return (
    <DocContext.Provider value={{ docType, setDocType }}>
      <AdminAdapter session={session}>
        {/* TODO: Add Endurance Labs Campaign Manager resources here */}
      </AdminAdapter>
    </DocContext.Provider>
  );
};

const AdminWithOIDC = () => {
  // Can't use next-auth/middleware because of https://github.com/nextauthjs/next-auth/discussions/7488
  const { data: session, status } = useSession();

  if (status === "loading") {
    return <SyncLoader size={8} color="#46B6BF" />;
  }

  // @ts-ignore
  if (!session || session?.error === "RefreshAccessTokenError") {
    (async () => await signIn("keycloak"))();

    return;
  }

  // @ts-ignore
  return <AdminWithContext session={session} />;
};

const Admin = () => (
  <>
    <Head>
      <title>Endurance Labs Campaign Manager</title>
    </Head>

    {/*@ts-ignore*/}
    <AdminWithOIDC />
  </>
);

export default Admin;
