"use client";

import {
  List,
  Datagrid,
  TextField,
  ReferenceField,
  NumberField,
  UrlField,
} from "react-admin";

export const ChannelList = () => (
  <List
    perPage={25}
    sort={{ field: "createdAt", order: "DESC" }}
    exporter={false}
  >
    <Datagrid rowClick="show" bulkActionButtons={false}>
      <TextField source="name" label="Canal" />
      <ReferenceField source="campaign" reference="admin/campaigns" label="Campagne">
        <TextField source="name" />
      </ReferenceField>
      <TextField source="bitlink" label="Bitlink" />
      <UrlField source="targetUrl" label="URL cible" />
      <NumberField source="totalClicks" label="Clics" />
    </Datagrid>
  </List>
);
