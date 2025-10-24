import { View, Text, Modal, StyleSheet, TouchableOpacity, Alert } from "react-native"
import { Ionicons } from "@expo/vector-icons"

interface FeatureLockedModalProps {
  visible: boolean
  onClose: () => void
  featureName: string
  requiredPlan: string
}

export default function FeatureLockedModal({ visible, onClose, featureName, requiredPlan }: FeatureLockedModalProps) {
  const handleUpgrade = () => {
    Alert.alert("Upgrade Plan", `Upgrade to ${requiredPlan} plan to access ${featureName}?`, [
      { text: "Cancel", onPress: () => {} },
      {
        text: "Upgrade",
        onPress: () => {
          onClose()
        },
      },
    ])
  }

  return (
    <Modal visible={visible} animationType="fade" transparent={true}>
      <View style={styles.container}>
        <View style={styles.modalContent}>
          <Ionicons name="lock-closed" size={48} color="#dc3545" />
          <Text style={styles.title}>Feature Locked</Text>
          <Text style={styles.message}>
            {featureName} is only available on {requiredPlan} plan
          </Text>

          <TouchableOpacity style={styles.upgradeButton} onPress={handleUpgrade}>
            <Text style={styles.upgradeButtonText}>Upgrade Now</Text>
          </TouchableOpacity>

          <TouchableOpacity style={styles.closeButton} onPress={onClose}>
            <Text style={styles.closeButtonText}>Maybe Later</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "rgba(0, 0, 0, 0.6)",
    justifyContent: "center",
    alignItems: "center",
  },
  modalContent: {
    backgroundColor: "#fff8ef",
    borderRadius: 20,
    padding: 24,
    alignItems: "center",
    width: "80%",
    borderWidth: 2,
    borderColor: "#deb887",
  },
  title: {
    fontSize: 20,
    fontWeight: "bold",
    color: "#8b4513",
    marginTop: 16,
    marginBottom: 8,
  },
  message: {
    fontSize: 14,
    color: "#666",
    textAlign: "center",
    marginBottom: 20,
  },
  upgradeButton: {
    backgroundColor: "#deb887",
    paddingVertical: 12,
    paddingHorizontal: 24,
    borderRadius: 8,
    marginBottom: 12,
    width: "100%",
    alignItems: "center",
  },
  upgradeButtonText: {
    color: "#fff",
    fontWeight: "600",
    fontSize: 14,
  },
  closeButton: {
    paddingVertical: 12,
    paddingHorizontal: 24,
    borderRadius: 8,
    width: "100%",
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#deb887",
  },
  closeButtonText: {
    color: "#8b4513",
    fontWeight: "600",
    fontSize: 14,
  },
})
